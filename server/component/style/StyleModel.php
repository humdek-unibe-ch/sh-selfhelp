<?php
/* This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/. */
?>
<?php
require_once __DIR__ . "/../BaseModel.php";
require_once __DIR__ . "/StyleComponent.php";
require_once __DIR__ . "/BaseStyleComponent.php";
require_once __DIR__ . "/IStyleModel.php";
require_once __DIR__ . "/BaseStyleModel.php";
/**
 * This class is used to prepare all data related to the style component such
 * that the data can easily be displayed in the view of the component.
 */
class StyleModel extends BaseModel implements IStyleModel
{
    /* Constants **************************************************************/

    /**
     * An accepted URL parameter name: starts with a letter, so it can never
     * collide with the `__` prefixed internal query keys.
     */
    const URL_PARAM_NAME_PATTERN = '/^[A-Za-z][A-Za-z0-9_]{0,63}$/';

    /**
     * An accepted URL parameter value: ids and keys only. The values end up
     * in raw SQL fragments (`filter`) and in JSON (`data_config`), anything
     * else counts as absent.
     */
    const URL_PARAM_VALUE_PATTERN = '/^[A-Za-z0-9_.-]{0,64}$/';

    /**
     * Names the core already uses in the query string of style URLs.
     */
    const URL_PARAM_RESERVED = array('record', 'sid', 'section_id', 'parent_id', 'relation');

    /* Private Properties *****************************************************/

    /**
     * The ID of the section.
     */
    protected $section_id;

    /**
     * The name of the section.
     */
    protected $section_name;

    /**
     * The name of the style associated to the section.
     */
    protected $style_name;

    /**
     * The type of the style associated to the section.
     */
    protected $style_type;

    /**
     * The collection of fields that are attributed to this style component.
     */
    protected $db_fields;

    /** 
     * An array of get parameters.
     */
    protected $params;

    /**
     * The id of the parent page
     */    
    protected $id_page;  

    /**
     * If an entry record is passed from style entryVie to its children
     */
    protected $entry_record;

    /**
     * The result of the computeted condition
     */    
    protected $condition_result; 

    /**
     * The DB field data config
     */
    protected $data_config;

    /**
     * The parent id if it exists
     */
    protected $parent_id;

    /**
     * The relation if the component. Does it belong ot a page or a section, etc
     */
    protected $relation;

    /**
     * Keep data that can be printed out for debugging
     */
    protected $debug_data;

    /**
     * keep the interpolation data
     */
    protected $interpolation_data;

    /**
     * The name of the text field that declares the URL parameters this style
     * accepts (`name=default&name2=default2`), or null if it accepts none.
     * Opt-in per model, see accept_url_params().
     */
    protected $url_params_field = null;

    /**
     * The accepted URL parameters (name => value), see accept_url_params().
     */
    protected $url_params = array();

    /* Constructors ***********************************************************/

    /**
     * The constructor fetches a section item from the database and assignes
     * the fetched content to private class properties.
     *
     * @param object $services
     *  The service handler instance which holds all services
     * @param int $id
     *  The id of the database section item to be rendered.
     * @param array $params
     *  The list of get parameters to propagate.
     * @param number $id_page
     *  The id of the parent page
     * @param array $entry_record
     *  An array that contains the entry record information.
     */
    public function __construct($services, $id, $params=array(), $id_page=-1, $entry_record=array())
    {
        parent::__construct($services);
        $this->section_id = $id;
        $this->params = $params;
        $this->id_page = $id_page; 
        $this->entry_record = $entry_record;
        $this->initialize();
                
    }

    /* Private Methods ********************************************************/    

    public function initialize()
    {
        $class = get_class($this);
        $this->services->get_clockwork()->startEvent("[$class][initialize]");
        $this->style_name = $this->get_style_name_by_section_id($this->section_id);        
        if(isset($this->params['parent_id'])){
            $this->parent_id = $this->params['parent_id'];
        }
        if(isset($this->params['relation'])){
            $this->relation = $this->params['relation'];
        }
        if(!$this->is_cms_page())
        {
            $_SESSION['gender'] = $_SESSION['user_gender'];
            $_SESSION['language'] = $_SESSION['user_language'];
        }
        $this->db_fields['id'] = array(
            "content" => $this->section_id,
            "type" => "internal",
        );                                
        $fields = $this->db->fetch_section_fields($this->section_id);
        if ($this->url_params_field !== null && !$this->is_cms_page()) {
            // before set_db_fields(): every field may use {{__name__}}
            $this->accept_url_params($fields);
        }
        $this->set_db_fields($fields);   
        if(!$this->style_name){
            return;
        }         

        if (!$this->is_cms_page()) {
            $this->calc_condition();
        }

        if (($this->is_cms_page() || $this->condition_result['result'])) {
            $this->loadChildren($this->entry_record);
        }
        $class = get_class($this);
        $this->services->get_clockwork()->endEvent("[$class][initialize]");
    }   

    /**
     * Get entries values if there are any set
     * @param $condition
     * The condition value array
     * @retval array
     * Return the condition array
     */
    private function get_entry_values($condition){
        $condition = $this->get_entry_value($this->entry_record, json_encode($condition));
        return json_decode($condition, true);
    }

    /**
     * Get params starting with $ fot the entry output
     * @param string $input
     * The field value that contain params
     * @retval array 
     * Array with all params in the field value
     */
    private function get_entry_param($input)
    {        
        $res = [];
        if(!$input){
            return $res;    
        }
        if(is_array($input)){
            $input = json_encode($input);
        }
        preg_match_all('~\$\w+\b~', $input, $m);
        foreach ($m as $key => $value) {
            foreach ($value as $k => $param) {
                if ($param) {
                    $param_name = str_replace('$', '', $param);
                    $res[] = $param_name;
                }
            }
        }
        return $res;
    }

    /**
     * Load the children of the section
     */
    protected function loadChildren(){
        $db_children = $this->db->fetch_section_children($this->section_id);
        foreach($db_children as $child)
        {
            $this->params['parent_id'] = $child['parent_id'];
            $this->params['relation'] = $child['relation'];
            $this->children[$child['name']] = new StyleComponent($this->services, intval($child['id']), $this->params, $this->id_page, $this->entry_record);
        }
    }           

    /**
     * Accept the URL parameters declared in the field `$url_params_field`
     * (text, `name=default&name2=default2`, same notation as `extra_params`
     * of the Qualtrics survey, but incoming) and make them available to this
     * style and all its descendants.
     *
     * Per declared name the value is, in this order: a parameter of that name
     * already in `$this->params` (route parameter or a parameter a parent
     * style accepted), `?name=` of the query string, the default. A default
     * may contain placeholders, they are resolved against the entry record
     * and the global variables (earlier declared names included). Empty
     * values count as absent; names and values that do not match
     * URL_PARAM_NAME_PATTERN / URL_PARAM_VALUE_PATTERN as well.
     *
     * Every declared name is always defined, possibly as an empty string, and
     * written into `$this->params`: `{{__name__}}` works in every field of the
     * style and of its descendants (filter, data_config, css, texts) and
     * `#name` in a data_config. This matters, a filter that still contains
     * `{{` is dropped by UserInput::get_data() and lists everything.
     *
     * Must run before set_db_fields() so every field can use the values.
     *
     * @param array $fields
     *  The section fields as returned by PageDb::fetch_section_fields().
     */
    protected function accept_url_params($fields)
    {
        $declaration = '';
        foreach ($fields as $field) {
            if ($field['name'] === $this->url_params_field) {
                $declaration = (string)$field['content'];
                break;
            }
        }
        // the CMS stores text fields HTML-escaped (`&` as `&amp;`)
        $declaration = trim(htmlspecialchars_decode($declaration, ENT_QUOTES));
        $accepted = array();
        if ($declaration !== '') {
            $reserved = $this->url_params_reserved();
            foreach (explode('&', $declaration) as $pair) {
                $parts = explode('=', $pair, 2);
                $name = trim($parts[0]);
                if (!preg_match(self::URL_PARAM_NAME_PATTERN, $name)
                        || in_array($name, $reserved, true)
                        || isset($accepted[$name])) {
                    continue;
                }
                $value = $this->url_param_value($this->params[$name] ?? null);
                if ($value === '') {
                    $value = $this->url_param_value($_GET[$name] ?? null);
                }
                if ($value === '') {
                    $default = trim($parts[1] ?? '');
                    if (strpos($default, '{{') !== false) {
                        if ($this->entry_record) {
                            $default = $this->get_entry_value($this->entry_record, $default, true);
                        }
                        $default = $this->db->replace_calced_values($default, $this->get_global_vars());
                        $default = $this->db->unmark_interpolation_values($default);
                    }
                    $value = $this->url_param_value($default);
                }
                $accepted[$name] = $value;
                // later declared defaults, fields and children see it
                $this->params[$name] = $value;
            }
        }
        $this->url_params = $accepted;
    }

    /**
     * Validate a raw URL parameter value.
     *
     * @param mixed $raw
     *  The raw value: route parameter, query string value or default.
     * @retval string
     *  The value, or the empty string if it is absent, not a scalar or does
     *  not match URL_PARAM_VALUE_PATTERN.
     */
    private function url_param_value($raw)
    {
        if (!is_string($raw) && !is_int($raw)) {
            return '';
        }
        $raw = (string)$raw;
        return preg_match(self::URL_PARAM_VALUE_PATTERN, $raw) ? $raw : '';
    }

    /**
     * The names a style must not accept as URL parameter because its own
     * endpoints already use them in the query string. A style overrides this
     * to add the names of its own endpoints.
     *
     * @retval array
     *  The reserved names.
     */
    protected function url_params_reserved()
    {
        return self::URL_PARAM_RESERVED;
    }

    /**
     * Parse the page params and if they are needed in the config they are replaced with their values
     * @param array $data_config
     * The json config
     * @retval array the json parsed and parameters assigned
     */
    private function parse_params($data_config)
    {
        $str_data = json_encode($data_config);
        preg_match_all('~#\w+\b~', $str_data, $m);
        foreach ($m as $key => $value) {
            if ($value) {
                $param_name = str_replace('#', '', $value[0]);
                if (isset($this->params[$param_name])) {
                    $ser_data = str_replace($value[0], $this->params[$param_name], $str_data);
                }
            }
        }
        return isset($ser_data) ? json_decode($ser_data, true) : $data_config;
    }
    
    /**
     * Check if there is dynamic data that should be calculated. If there are it is calculated and returned
     * @param object $field
     * The field which we are checking
     * @param object $data_config
     * The data config as json object
     * @param string $field_key = 'content'
     * The field key that we want to take some dynamic data. The default one is `content`
     * @return string
     * Return the field content
     */
    protected function calc_dynamic_values($field, $data_config, $field_key = 'content'){
        //adjust entry records 
        $this->debug_data['field'] = $field;
        $this->debug_data['data_config'] = $data_config;
        if ($this->is_cms_page()) {
            return $field[$field_key];
        }
        $user_name = $this->db->fetch_user_name();
        $user_code = $this->db->get_user_code();
        $user_email = $this->db->fetch_user_email();
        // Markdown needs real newlines in multi-line values; every other field type keeps
        // the JSON-safe escaping (SurveyJS, JSON Mapper, code, ...).
        $escape_controls = !in_array($field['type'] ?? '', array('markdown', 'markdown-inline'), true);
        // The value of a textarea is plain text and is submitted as it is. A value that is
        // JSON text itself ({"a": "{{name}}"}) keeps the escaping.
        if ($field_key === 'content' && ($field['style'] ?? '') === 'textarea' && ($field['name'] ?? '') === 'value'
                && !preg_match('~^\s*(?:\[|\{(?!\{))~', (string)$field[$field_key])) {
            $escape_controls = false;
        }
        if ($this->entry_record) {
            //adjust entry value; the marks keep the entered text out of the passes below
            $field[$field_key] = $this->get_entry_value($this->entry_record, $field[$field_key], true, $escape_controls);
            $this->debug_data['entry_record'] = $this->entry_record;
            $this->interpolation_data['entry_record'] = $this->entry_record;
        }
        // replace the field content with the global variables
        if ($field[$field_key]) {
            $global_vars = $this->get_global_vars();
            $this->debug_data['global_vars'] = $global_vars;
            $this->interpolation_data['global_vars'] = $global_vars;
            if(strpos($field[$field_key], '__language__') !== false){
                $language = $this->db->get_user_language_id($_SESSION['id_user']);
                $global_vars['__language__'] = $language;
            }
            $field[$field_key] = $this->db->replace_calced_values($field[$field_key], $global_vars, $escape_controls);
            $field[$field_key] = str_replace('@user_code', $user_code, $field[$field_key]);
            $field[$field_key] = str_replace('@project', $_SESSION['project'], $field[$field_key]);
            $field[$field_key] = str_replace('@user_email', $user_email, $field[$field_key]);
            $field[$field_key] = str_replace('@user', $user_name, $field[$field_key]);            
            $global_values = $this->db->get_global_values();
            $this->debug_data['global_values'] = $global_values; 
            $this->interpolation_data['global_values'] = $global_values; 
            if($global_values){
                $field[$field_key] = $this->db->replace_calced_values($field[$field_key],  $global_values, $escape_controls);
            }
            if ($data_config && $field['name'] != 'data_config') {
                // if there is data_config set and the field is not data_config, try to get dynamic data
                if (!is_array($this->interpolation_data) || !array_key_exists('data_config_retrieved', $this->interpolation_data)) {
                    $fields = $this->retrieve_data($data_config);
                    $this->debug_data['data_config_retrieved'] = $fields;
                    $this->interpolation_data['data_config_retrieved'] = $fields;
                } else {
                    $fields = $this->interpolation_data['data_config_retrieved'];
                }
                $marked_fields = $this->db->mark_interpolation_values($fields);
                $field[$field_key] = $this->db->replace_calced_values($field[$field_key], $marked_fields, $escape_controls);
                if ($fields) {
                    foreach ($marked_fields as $field_name => $field_value) {
                        if (isset($field_name[0]) && $field_name[0] == '@') {
                            $field[$field_key] = str_replace($field_name, $field_value, $field[$field_key]);
                        }
                    }
                }
            }
            $field[$field_key] = $this->db->unmark_interpolation_values($field[$field_key]);
        }
        $this->debug_data['new_field_' . $field_key] = $field[$field_key];
        $this->debug_data['new_field_' . $field_key . '_object'] = $field[$field_key] ? json_decode($field[$field_key]) : false;
        return $field[$field_key];
    }

    /**
     * Set JSON mapping data based on meta information.
     *
     * This function takes a reference to a field array and modifies its 'content' 
     * structure based on the provided 'meta' data, which is represented as key-value pairs.
     *
     * @param array &$field - A reference to the field array to be modified.
     *                       It should have 'content' and 'meta' sub-arrays.
     * @return void
     */
    private function set_json_mapping(&$field)
    {
        $current = &$field['content'];
        foreach ($field['meta'] as $key => $map_value) {
            $map = explode(".",
                $key
            );
            if (is_string($map_value)) {
                $map_value_obj = json_decode($map_value, true);
                if (json_last_error() == JSON_ERROR_NONE) {
                    $map_value = $map_value_obj;
                }
            }
            foreach ($map as $key_map) {
                if (!isset($current[$key_map])) {
                    $current[$key_map] = [];
                }
                $current = &$current[$key_map];
            }
            $current = $map_value;
            $current = &$field['content'];
        }
    }

    /* Protected Methods ******************************************************/

    /**
     * Returns an url given a router keyword. The keyword \#back will generate
     * the url of the last visited page or the home page if the last visited
     * page is the current page or unknown. The keyword \#self points to the
     * current page.
     *
     * @retval string
     *  The generated url.
     */
    protected function get_url($url)
    {
        return $this->router->get_url($url);
    }

    /**
     * Set the content of a db_field attribute of the model.
     *
     * @param string $key
     *  The name of the db field.
     * @param mixed $content
     *  The content of the db field.
     */
    protected function set_db_field($key, $content)
    {
        if($this->get_db_field_full($key) == "") return;
        $this->db_fields[$key]['content'] = $content;
    }

    /**
     * Set the db_fields attribute of the model. Each field is assigned as an
     * key => value element where the key is the field name and the value the
     * field content.
     *
     * @param array $fields
     *  An array of field items where one item is an associative array of the
     *  form:
     *   "name" => name of the db field
     *   "content" => the content of the db field
     */
    protected function set_db_fields($fields)
    {        
        $is_cms = $this->is_cms_page();
        $data_config = null;
        if (!$is_cms) {
            $user_name = $this->db->fetch_user_name();
            $user_code = $this->db->get_user_code();
            $user_email = $this->db->fetch_user_email();
            $data_config_key = array_search('data_config', array_column($fields, 'name'));
            $data_config = $data_config_key !== false ? $fields[$data_config_key]['content'] : null;
            if ($data_config) {
                if ($this->entry_record) {
                    //adjust entry value; the marks keep the entered text out of the passes below
                    $data_config = $this->get_entry_value($this->entry_record, $data_config, true);
                }
                // if data_config is set replace if there are any globals
                $global_vars = $this->get_global_vars();
                if(strpos($data_config, '__language__') !== false){
                    $language = $this->db->get_user_language_id($_SESSION['id_user']);
                    $global_vars['__language__'] = $language;
                }
                $data_config = $this->db->replace_calced_values($data_config, $global_vars);
                
                $data_config = str_replace('@user_code', $user_code, $data_config);
                $data_config = str_replace('@project', $_SESSION['project'], $data_config);
                $data_config = str_replace('@user_email', $user_email, $data_config);
                $data_config = str_replace('@user', $user_name, $data_config);            
                $global_values = $this->db->get_global_values(); 
                if($global_values){
                    $data_config = $this->db->replace_calced_values($data_config,  $global_values);
                }
                // An entered @ is restored (e.g. an email in a filter); entered braces stay
                // marked, so a filter never contains a {{placeholder}} typed by a user
                $data_config = $this->db->unmark_interpolation_values($data_config, array('@'));
                $data_config = json_decode($data_config, true);
            }
        }
        foreach($fields as $field)
        {            

            // set style info
            $this->style_name = $field['style'];
            $this->style_type = $field['type'];
            $this->section_name = $field['section_name'];
            
            // load dynamic data if needed
            if (!$is_cms) {
                $field['content'] = $this->calc_dynamic_values($field, $data_config);
                if(isset($field['meta']) && $field['meta']){
                    $field['meta'] = $this->calc_dynamic_values($field, $data_config, 'meta');    
                }
            } else {
                $this->debug_data['field'] = $field;
                $this->debug_data['data_config'] = $data_config;
            }
            

            $default = $field["default_value"] ?? "";
            if ($field['name'] == "url") {
                $field['content'] = $this->get_url($field['content']);
            } else if ($field['type'] == "markdown") {
                $field['content'] = $this->parsedown->text($field['content']);
            } else if ($field['type'] == "markdown-inline") {
                $field['content'] = $this->parsedown->line($field['content']);
            } else if ($field['type'] == "json") {
                // the field is json, check the JSON mapper if there are some mapping in the meta field  
                if ($field['style'] == 'select') {
                    // if the style is select then strip slashes
                    $field['content']  = $field['content'] ? json_decode(stripslashes($field['content']), true) : array();
                } else {
                    $decoded = json_decode($field['content'], true);

                    // If decode failed or still a string (likely double-encoded)
                    if (json_last_error() !== JSON_ERROR_NONE || is_string($decoded)) {
                        $stripped = stripslashes($field['content']);
                        $decoded = json_decode($stripped, true);
                    }
                
                    // Assign only if final decode succeeded
                    $field['content'] = (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : array();
                }                
                if(isset($field['meta']) && $field['meta']){
                    $field['meta'] = json_decode($field['meta'], true);
                    $this->set_json_mapping($field);
                }
                /* $field['content'] = $this->json_style_parse($field['content']); */
            } else if ($field['type'] == "condition") {
                $field['content'] = $field['content'] ? json_decode($field['content'], true) : array();
            } else if ($field['type'] == "data-config") {
                $field['content'] = $field['content'] ? json_decode($field['content'], true) : array();
            } else if ($this->user_input->is_new_ui_enabled() && $this->is_link_active("cmsUpdate") && $field['name'] == "css") {
                // if it is the new UI and in edit mode remove the custom css for better visibility
                $field['content'] = '';
            }
            $this->db_fields[$field['name']] = array(
                "content" => $field['content'],
                "meta" => $field['meta'],
                "type" => $field['type'],
                "id" => $field['id'],
                "default" => $default,
            );
        }
    }    

    /* Public Methods *********************************************************/    

    /**
     * Calculate condition if it exists and assign the value to the property 'condition_result'.
     * 
     * This function calculates a condition if it exists and assigns the computed value to the property 'condition_result'.
     * 
     * @return array The computed condition result.
     */
    public function calc_condition(){
        $condition = $this->get_db_field('condition', '');
        if ($condition != '') {
            if ($this->entry_record) {
                $condition = $this->get_entry_values($condition);
            }
        }        
        $this->condition_result = $this->services->get_condition()->compute_condition($condition, null, $this->get_db_field('id'));
        return $this->condition_result;
    }    

    /**
     * Returns the content of a data field given a specific key. If the key does
     * not exist an empty string is returned.
     *
     * @param string $key
     *  A database field name.
     * @param mixed $default
     *  The default field value to be returned if the field is not set.
     *
     * @retval string
     *  The content of the field specified by the key. An empty string if the
     *  key does not exist.
     */
    public function get_db_field($key, $default="")
    {
        $field = $this->get_db_field_full($key);
        if (isset($field['content'])) {
            if ($field['content'] == "") {
                if (isset($field['default']) && $field['default'] != "")
                    return $field['default'];
                else
                    return $default;
            }
            return $field['content'];
        } else {
            return $default;
        }
    }

    /**
     * Returns the data field given a specific key. If the key does not exist,
     * an empty string is returned.
     *
     * @param string $key
     *  A database field name.
     *
     * @retval string
     *  The field specified by the key. An empty string if the
     *  key does not exist.
     */
    public function get_db_field_full($key)
    {
        if(array_key_exists($key, $this->db_fields))
            return $this->db_fields[$key];
        else
            return "";
    }

    /**
     * Returns the db field array where each field item is stores as a key,
     * value pair. The key corresponds to the name of the field and the value to
     * the content of the field.
     *
     * @retval array
     *  The key, value pairs describing data fields.
     */
    public function get_db_fields()
    {
        return $this->db_fields;
    }

    /**
     * Returns the style name. This will be used to load the corresponding
     * template.
     *
     * @retval string
     *  The style name.
     */
    public function get_style_name()
    {
        return $this->style_name;
    }

    /**
     * Returns the style type.
     *
     * @retval string
     *  The style type.
     */
    public function get_style_type()
    {
        return $this->style_type;
    }

    /**
     * Returns the section name.
     *
     * @retval string
     *  The section name.
     */
    public function get_section_name()
    {
        return $this->section_name;
    }

    /**
     * Search for a child section of a specific name.
     *
     * @param string $name
     *  The name of the section to be seacrhed
     * @retval reference
     *  Reference to the section instance.
     */
    public function &get_child_section_by_name($name)
    {
        if(array_key_exists($name, $this->children))
            return $this->children[$name];
        foreach($this->children as $child)
        {
            $section = $child->get_child_section_by_name($name);
            if($section !== null)
                return $section;
        }
        return null;
    }

    /**
     * This function is called after the style component is created via the
     * CMS. Redefine within the style.
     */
    public function cms_post_create_callback($model, $section_name,
        $section_style_id, $relation, $id) { }

    /**
     * This function is called after the style component is updated via the
     * CMS. Redefine within the style.
     */
    public function cms_post_update_callback($model, $data) { }

    /**
     * This function is called before the style component is updated via the
     * CMS. Redefine within the style.
     */
    public function cms_pre_update_callback($model, $data) { }

     /**
     * Retrieve the data based on the JSON configuration
     * @param array $data_config
     * JSON structure
     * @retval array with the retrieved fields and their values, empty string if fails.
     */
    public function retrieve_data($data_config)
    {
        $parsed_data = $this->parse_params($data_config);
        if (!$parsed_data) {
            return '';
        } else {
            return $this->fetch_data($parsed_data);
        }
    }

    /**
     * Get style name by id
     * @param int $style_id
     * The id of the style
     * @retval string
     * Return the name of the style
     */
    public function getStyleNameById($style_id)
    {
        $key = $this->db->get_cache()->generate_key($this->db->get_cache()::CACHE_TYPE_STYLES, $style_id, [__FUNCTION__]);
        $get_result = $this->db->get_cache()->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $res = $this->db->query_db_first(
                'select name from styles where id = :id',
                array(":id" => $style_id)
            );
            $this->db->get_cache()->set($key, $res['name']);
            return $res['name'];
        }
    }

    /**
     * Getter function to get the entry record
     * @retval array 
     * the entry record
     */
    public function get_entry_record()
    {
        return $this->entry_record;
    }

    /**
     * Get the already computed condition result
     *
     * @retval array
     *  The result array
     */
    public function get_condition_result()
    {
        // check if there is a condition set, if not return true as there is no condition so it cannot be false
        return $this->condition_result == null ? array("result" => true) : $this->condition_result;
    }    

    /**
     * Getter, get the params
     * @retval array 
     * the params array
     */
    public function get_params(){
        return $this->params;
    }

    /**
     * Getter, get the id_page
     * @retval int 
     * Returns the id of the page
     */
    public function get_id_page(){
        return $this->id_page;
    }      

    /**
     * Get the value which is parsed with all params
     * @param array $entry_data
     * Array with the entry row
     * @param string value
     * The field value
     * @param bool $keep_marks
     * The placeholder characters of the inserted entry values stay marked
     * (see PageDb::mark_interpolation_values()), for a caller that
     * interpolates the result again and removes the marks afterwards.
     * @param bool $escape_controls
     * See PageDb::replace_calced_values(); false keeps real newlines (Markdown).
     * @retval string
     * Return the value replaced with the params
     */
    public function get_entry_value($entry_data, $value, $keep_marks = false, $escape_controls = true)
    {
        if(!$value){
            return $value;
        }

        // Entry values are entered by users: their {{...}} and @... are text, never placeholders
        $value = $this->db->replace_calced_values($value, $this->db->mark_interpolation_values($entry_data), $escape_controls);
        $user_name = $this->db->fetch_user_name();
        $user_code = $this->db->get_user_code();
        $value = $this->db->replace_calced_values($value, array(
            '@user_code' => $user_code,
            '@project' => $_SESSION['project'],
            '@user' => $user_name
        ));
        return $keep_marks ? $value : $this->db->unmark_interpolation_values($value);
    }

    /**
     * Check if the style can have children
     * @retval boolean
     * Return true if it can and false if it cannot
     */
    public function can_have_children(){
        $key = $this->db->get_cache()->generate_key($this->db->get_cache()::CACHE_TYPE_STYLES, $this->style_name, [__FUNCTION__]);
        $get_result = $this->db->get_cache()->get($key);
        if ($get_result !== false) {
            return $get_result['result'];
        } else {
            $res = $this->db->query_db_first(
                "SELECT style_id
                FROM view_style_fields
                WHERE field_name = 'children' AND style_name = :name;",
                array(":name" => $this->style_name)
            );
            $this->db->get_cache()->set($key, array('result' =>isset($res['style_id'])));
            return isset($res['style_id']);
        } 
    }

    /**
     * Getter - get the parent id
     * @retval int 
     * the parent id
     */
    public function get_parent_id(){
        return $this->parent_id;
    }

    /**
     * Getter - get the relation
     * @retval string
     * Return the relation
     */
    public function get_relation(){
        return $this->relation;
    }

    /**
     * Get style name by section id
     * @param int $id
     * The section id
     * @return mixed
     * Return the style name or false
     */
    public function get_style_name_by_section_id($id)
    {
        $res = $this->db->fetch_section_info_by_id($id);
        if ($res && isset($res['style'])) {
            return $res['style'];
        } else {
            return false;
        }
    }

    /**
     * Get the debug data
     * @return object
     * Return the debug data
     */
    public function get_debug_data()
    {
        return $this->debug_data;
    }

    /**
     * Get the debug data
     * @param object $debug_data
     * Debug data object
     */
    public function set_debug_data($debug_data)
    {
        $this->debug_data = $debug_data;
    }

    /**
     * Get the interpolation data
     * @return array
     * Return the interpolation data
     */
    public function get_interpolation_data()
    {
        return $this->interpolation_data;
    }

    /**
     * Retrieves global variables for use within the application.
     * @return array An array containing global variables such as user code, project, user name, keywords, and platform.
     */
    public function get_global_vars()
    {
        $global_vars = $this->db->get_global_vars();
        $global_vars['__keyword__'] = $this->router->get_keyword_from_url();
        foreach ($this->params as $key => $value) {
            $global_vars['__' . $key . '__'] = $value;
        }
        return $global_vars;
    }    

    /**
     * Get the URL parameters this style accepted, see accept_url_params().
     *
     * @retval array
     *  name => value, every declared name is present (possibly '').
     */
    public function get_url_params()
    {
        return $this->url_params;
    }

    /**
     * Sets the entry record.
     *
     * This method assigns the provided entry record to the `entry_record` property of the object.
     *
     * @param {Object} entry_record - The entry record to be assigned.
     */
    public function set_entry_record($entry_record)
    {
        $this->entry_record = $entry_record;
    }
    
}
?>