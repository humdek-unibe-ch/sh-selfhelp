<?php
/* This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/. */
?>
<?php
require_once __DIR__ . '/BaseDb.php';

/**
 * Class to handle the communication with the DB
 *
 * @author moiri
 */
class PageDb extends BaseDb
{

    /* Constants **************************************************************/

    /**
     * Stand-ins (Unicode private use characters) for the characters of
     * placeholders ({{name}}, @user) in values entered by users. See
     * mark_interpolation_values().
     */
    const INTERPOLATION_MARKS = array('{' => "\u{E000}", '}' => "\u{E001}", '@' => "\u{E002}");

    /**
     * The characters (and their stand-ins) that are Markdown or placeholder
     * syntax, as HTML entities. See get_html_value().
     */
    const PLAIN_TEXT_ENTITIES = array(
        '\\' => '&#92;', '`' => '&#96;', '*' => '&#42;', '_' => '&#95;', '~' => '&#126;', '|' => '&#124;',
        '[' => '&#91;', ']' => '&#93;', '(' => '&#40;', ')' => '&#41;', '!' => '&#33;',
        '{' => '&#123;', '}' => '&#125;', '@' => '&#64;',
        "\u{E000}" => '&#123;', "\u{E001}" => '&#125;', "\u{E002}" => '&#64;'
    );

    /**
     * The tags `{{name|safe_html}}` keeps (what a rich text editor writes).
     * Every attribute is removed, except the href of a link. See get_safe_html().
     */
    const SAFE_HTML_TAGS = array(
        'p', 'br', 'hr', 'div', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's',
        'sub', 'sup', 'blockquote', 'pre', 'code', 'ul', 'ol', 'li', 'a',
        'table', 'thead', 'tbody', 'tr', 'th', 'td'
    );

    /* Private Properties *****************************************************/

    /**
     * The global values array
     */
    private $global_values;

    /* Constructors ***********************************************************/

    /**
     * Open a connection to a mysql database
     *
     * @param string $server
     *  Address of the server.
     * @param string $dbname
     *  Name of the database.
     * @param string $username
     *  The username of the database user.5
     * @param string $password
     *  The password of the database user.
     */
    function __construct($server, $dbname, $username, $password, $clockwork = null ) {
        parent::__construct( $server, $dbname, $username, $password, $clockwork );
        // $res = apcu_cache_info();
        // $this->cache->clear_cache();
        // $this->cache->clear_cache($this->cache::CACHE_TYPE_PAGES, 80);
    }

    /* Public Methods *********************************************************/

    /**
     * Get the title of a page by providing a link keyword.
     *
     * @param string $keyword
     *  A link keyword, used to identify router paths.
     * @retval string
     *  Either the title of the page or the string "Unknown" if the title could
     *  not be found.
     */
    public function get_link_title($keyword)
    {
        $info = $this->fetch_page_info($keyword);
        return $info['title'];
    }

    /**
     * Fetch all pages that are not internal.
     *
     * @retval array
     *  The db result array.
     */
    public function fetch_accessible_pages()
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_PAGES, $this->cache::CACHE_ALL, [__FUNCTION__, INTERNAL_PAGE_ID]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT p.id, p.keyword, p.url, p.parent, a.`name` AS `action`, nav_position
            FROM pages AS p
            LEFT JOIN actions AS a ON p.id_actions = a.id
            WHERE p.id_type != :type
            ORDER BY -nav_position desc, p.keyword";
            $res = $this->query_db($sql, array('type' => INTERNAL_PAGE_ID));
            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Fetch the child pages of a page which can be exported (pages with
     * sections), in the order of the header menu (pages which are not in the
     * menu last, by keyword). The access rights are not checked.
     *
     * @param int $id
     *  The id of the parent page.
     * @retval array
     *  The db result array with the keys 'id', 'keyword' and 'nav_position'.
     */
    public function fetch_exportable_child_pages($id)
    {
        $sql = "SELECT p.id, p.keyword, p.nav_position
            FROM pages AS p
            INNER JOIN actions AS a ON a.id = p.id_actions
            WHERE p.parent = :id AND a.`name` = 'sections'
            ORDER BY p.nav_position IS NULL, p.nav_position, p.keyword";
        $res = $this->query_db($sql, array(':id' => $id));
        return $res ? $res : array();
    }

    /**
     * Fetch the id of a field given the nam eof the field
     *
     * @param string $name
     * @retval mixed
     *  The id of the filed or false on failure
     */
    public function fetch_field_id_by_name($name)
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_FIELDS, $name, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT id FROM fields WHERE name = :name";
            $res = $this->query_db_first($sql, array('name' => $name));
            $this->cache->set($key, $res['id']);
            if (!$res) return false;
            return $res['id'];
        }
    }

    /**
     * Fetch the page id from the database, given a page keyword.
     *
     * @param int $keyword
     *  The page keyword.
     * @retval int
     *  The id of the page.
     */
    public function fetch_page_id_by_keyword($keyword)
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_PAGES, $keyword, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT p.id FROM pages AS p WHERE keyword=:keyword";
            $id = $this->query_db_first($sql, array(":keyword" => $keyword));
            $res = isset($id['id']) ? intval($id['id']) : $id;
            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Fetch the page keyword from the database, given a page id.
     *
     * @param int $id
     *  The page id.
     * @retval string
     *  The keyword of the page.
     */
    public function fetch_page_keyword_by_id($id)
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_PAGES, $id, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT p.keyword FROM pages AS p WHERE id=:id";
            $keyword = $this->query_db_first($sql, array(":id" => $id));
            $res = isset($keyword['keyword']) ? $keyword['keyword'] : $keyword;
            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Fetch the page  given a page id.
     *
     * @param int $id
     *  The page id.
     * @retval array
     *  The page columns.
     */
    public function fetch_page_by_id($id)
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_PAGES, $id, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT p.* FROM pages AS p WHERE id=:id";
            $page = $this->query_db_first($sql, array(":id" => $id));
            $this->cache->set($key, $page);
            return $page;
        }
    }

    /**
     * Fetch the main page information from the database, given a page id.
     *
     * @param int $id
     *  The page id.
     * @retval array
     *  The db result array.
     */
    public function fetch_page_info_by_id($id)
    {
        $keyword = $this->fetch_page_keyword_by_id($id);
        return $this->fetch_page_info($keyword);
    }

    /**
     * Fetch the main section information from the database, given a section id.
     *
     * @param int $id
     *  The section id.
     * @retval array
     *  The db result array.
     */
    public function fetch_section_info_by_id($id)
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_SECTIONS, $id, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT s.id, s.name, s.id_styles, st.name AS style
            FROM sections AS s
            LEFT JOIN styles AS st ON st.id = s.id_styles
            WHERE s.id = :id";
            $res = $this->query_db_first($sql, array(":id" => $id));
            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Fetch the main page information from the database.
     *
     * @param string $keyword
     *  The keyword identifying the page.
     * @retval array
     *  The db result array.
     */
    public function fetch_page_info($keyword)
    {
        if (!$keyword) {
            return;
        }
        $page_id = $this->fetch_page_id_by_keyword($keyword);
        if ($page_id > 0) {
            $page_info = $this->fetch_pages($page_id, isset($_SESSION['language']) && $_SESSION['language'] != '' ? $_SESSION['language'] : LANGUAGE);
            if ($page_info && $page_info["protocol"]) {
                $protocols = explode("|", $page_info["protocol"]);
                if (in_array("DELETE", $protocols)) {
                    $page_info["access_level"] = "delete";
                } else if (in_array("PATCH", $protocols)) {
                    $page_info["access_level"] = "update";
                } else if (in_array("PUT", $protocols)) {
                    $page_info["access_level"] = "insert";
                }
            }
            return $page_info;
        } else {
            return;
        }
    }

    /**
     * Fetch all children of a section in the navigation hierarchy.
     *
     * @param int $id
     *  The section id.
     * @retval array
     *  The db result array.
     */
    public function fetch_nav_children($id)
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_SECTIONS, $id, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT sn.child AS id, s.name, sn.position
            FROM sections_navigation AS sn
            LEFT JOIN sections AS s ON sn.child = s.id
            WHERE sn.parent = :id
            ORDER BY sn.position";
            $res = $this->query_db($sql, array(":id" => $id));
            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Fetch all section ids that are associated to a page, given a page id.
     *
     * @param int $id
     *  The page id.
     * @retval array
     *  The db result array.
     */
    public function fetch_page_sections_by_id($id)
    {
        $keyword = $this->fetch_page_keyword_by_id($id);
        return $this->fetch_page_sections($keyword);
    }

    /**
     * Fetch all section ids that are associated to a page.
     *
     * @param string $keyword
     *  The router keyword of the page.
     * @retval array
     *  The db result array where each entry has an 'id' field.
     */
    public function fetch_page_sections($keyword)
    {
        $page_id = $this->fetch_page_id_by_keyword($keyword); // convert the query to use page id  for the caching
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_PAGES, $page_id, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT ps.id_sections AS id, s.id_styles, s.name, s.owner,
            ps.position, p.id AS parent_id, '" . RELATION_PAGE_CHILDREN . "' AS relation
            FROM pages_sections AS ps
            LEFT JOIN pages AS p ON ps.id_pages = p.id
            LEFT JOIN sections AS s ON ps.id_sections = s.id
            WHERE p.id = :page_id
            ORDER BY ps.position, id";
            $res =  $this->query_db($sql, array(":page_id" => $page_id));
            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Fetch all section ids that are associated to a parent section.
     *
     * @param int $id
     *  The id of the section.
     * @retval array
     *  The db result array where each entry has an 'id' field.
     */
    public function fetch_section_children($id)
    {    
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_SECTIONS, $id, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT s.id, s.name, s.id_styles, sh.position, sh.parent AS parent_id, '" . RELATION_SECTION_CHILDREN . "' AS relation
            FROM sections_hierarchy AS sh
            LEFT JOIN sections AS s ON s.id = sh.child
            WHERE sh.parent = :id
            ORDER BY sh.position, s.id";
            $res =  $this->query_db($sql, array(":id" => $id));
            $this->cache->set($key, $res);            
            return $res;
        }
    }

    /**
     * Collect where a section is used: all its ancestor sections (through
     * the children hierarchy and the navigation hierarchy) and all pages which
     * list the section or one of its ancestors. A section can have several
     * parents, therefore the search goes level by level and visits every
     * section only once. This ends on circular references too.
     *
     * @param int $id
     *  The id of the section.
     * @retval mixed
     *  An array with the keys 'sections' (the ids of all ancestor sections,
     *  without the section itself) and 'pages' (the ids of all pages the
     *  section is used on). Both lists are empty for a section which is not
     *  assigned. False if the database failed, callers must not grant
     *  anything in this case.
     */
    public function fetch_section_lineage($id)
    {
        $id = intval($id);
        $visited = array($id => true);
        $pages = array();
        $level = array($id);
        while (count($level) > 0) {
            $in = implode(',', array_fill(0, count($level), '?'));
            $rows = $this->query_db(
                "SELECT parent AS id FROM sections_hierarchy WHERE child IN ($in)
                UNION SELECT parent FROM sections_navigation WHERE child IN ($in)",
                array_merge($level, $level)
            );
            $page_rows = $this->query_db(
                "SELECT id_pages AS id FROM pages_sections WHERE id_sections IN ($in)
                UNION SELECT id FROM pages WHERE id_navigation_section IN ($in)",
                array_merge($level, $level)
            );
            if ($rows === false || $page_rows === false) {
                return false;
            }
            foreach ($page_rows as $row) {
                $pages[intval($row['id'])] = true;
            }
            $level = array();
            foreach ($rows as $row) {
                $parent = intval($row['id']);
                if (!isset($visited[$parent])) {
                    $visited[$parent] = true;
                    $level[] = $parent;
                }
            }
        }
        unset($visited[$id]);
        return array(
            "sections" => array_keys($visited),
            "pages" => array_keys($pages),
        );
    }

    /**
     * Fetch the content of the section fields from the database given a section
     * id.
     *
     * @param int $id
     *  The id of the section.
     * @retval array
     *  The db result array where each entry has the following fields
     *   'name': the name of the section field
     *   'content': the content of the section field
     */
    public function fetch_section_fields($id)
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_SECTIONS, $id, [__FUNCTION__, $_SESSION['language'], $_SESSION['gender']]);
        $get_result = $this->cache->get($key);
        $res = array();
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT 
                    f.id AS id, 
                    f.name, 
                    ft.name AS type,
                    COALESCE(
                        CASE
                            WHEN f.display = 0 THEN (
                                SELECT 
                                    COALESCE(
                                        (SELECT content FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = 1 AND sft.id_genders = 1 LIMIT 1),
                                        sf.default_value
                                    )
                            )
                            ELSE (
                                SELECT 
                                    COALESCE(
                                        (SELECT content FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = :id_language AND sft.id_genders = :gender AND content <> '' LIMIT 1),
                                        (SELECT content FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = :def_lang AND sft.id_genders = :gender AND content <> '' LIMIT 1),
                                        (SELECT content FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = :id_language AND sft.id_genders = :def_gender AND content <> '' LIMIT 1),
                                        (SELECT content FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = :def_lang AND sft.id_genders = :def_gender AND content <> '' LIMIT 1),
                                        ''
                                    )
                            )
                        END,
                        ''
                    ) AS content,
                    COALESCE(
                        CASE
                            WHEN f.display = 0 THEN (
                                SELECT 
                                    COALESCE(
                                        (SELECT meta FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = 1 AND sft.id_genders = 1 LIMIT 1),
                                        ''
                                    )
                            )
                            ELSE (
                                SELECT 
                                    COALESCE(
                                        (SELECT meta FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = :id_language AND sft.id_genders = :gender AND content <> '' LIMIT 1),
                                        (SELECT meta FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = :def_lang AND sft.id_genders = :gender AND content <> '' LIMIT 1),
                                        (SELECT meta FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = :id_language AND sft.id_genders = :def_gender AND content <> '' LIMIT 1),
                                        (SELECT meta FROM sections_fields_translation AS sft WHERE sft.id_sections = s.id AND sft.id_fields = f.id AND sft.id_languages = :def_lang AND sft.id_genders = :def_gender AND content <> '' LIMIT 1),
                                        ''
                                    )
                            )
                        END,
                        ''
                    ) AS meta,
                    sf.default_value, 
                    st.name AS style, 
                    s.name AS section_name, 
                    f.display, 
                    s.id as section_id
                FROM 
                    sections AS s 
                LEFT JOIN 
                    styles_fields AS sf ON sf.id_styles = s.id_styles
                LEFT JOIN 
                    fields AS f ON f.id = sf.id_fields
                LEFT JOIN 
                    fieldType AS ft ON ft.id = f.id_type
                LEFT JOIN 
                    styles AS st ON st.id = s.id_styles
                LEFT JOIN 
                    styleType AS t ON t.id = st.id_type
                WHERE 
                    s.id = :id;";

            $res = $this->query_db($sql, array(
                ":id" => $id,
                ":id_language" => $_SESSION['language'],
                ":gender" => $_SESSION['gender'],
                ":def_lang" => LANGUAGE,
                ":def_gender" => MALE_GENDER_ID
            ));

            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Get the name of the current user.
     *
     * @retval string
     *  The user name if set, otherwise the user email.
     */
    public function fetch_user_name()
    {
        if (isset($_SESSION['user_name']) && $_SESSION['user_name'] != '') {
            return $_SESSION['user_name'];
        }
        $sql = "SELECT `name`, email FROM users WHERE id = :id";
        $res = $this->query_db_first($sql, array(":id" => $_SESSION['id_user']));
        if ($res && (isset($res['name']) || isset($res['email']))) {
            $_SESSION['user_name'] = isset($res['name']) ? $res['name'] : '';
            return $_SESSION['user_name'];
        } else {
            return "unknown";
        }
    }    

    /**
     * Get the user email of the current user.
     *
     * @retval string
     *  The user  email.
     */
    public function fetch_user_email()
    {
        if (isset($_SESSION['user_email']) && $_SESSION['user_email'] != ''&& $_SESSION['user_email'] != 'guest') {
            return $_SESSION['user_email'];
        }
        $sql = "SELECT email FROM users WHERE id = :id";
        $res = $this->query_db_first($sql, array(":id" => $_SESSION['id_user']));
        if ($res && isset($res['email'])) {
            $_SESSION['user_email'] = isset($res['email']) ? $res['email'] : '';
            return $_SESSION['user_email'];
        } else {
            return "unknown";
        }
    }  

    /**
     * Fetch the list of languages
     *
     * @retval array
     *  A list of db items where each item has the keys
     *   'id':      The id of the language.
     *   'locale':   
     *   'language':   
     *   'csv_separator':
     */
    public function fetch_languages()
    {
        $sql = "SELECT 1*id as id, locale, language, csv_separator FROM languages where id > 1;";
        return $this->query_db($sql);
    }

    /**
     * Fetch the list of genders
     *
     * @retval array
     *  A list of db items where each item has the keys
     *   'id':      The id of the gender.
     *   'name':   
     */
    public function fetch_genders()
    {
        $sql = "SELECT 1*id as id, name FROM genders";
        return $this->query_db($sql);
    }

    /**
     * Fetch cmsPreferences
     *
     * @retval array
     *  All preferences     
     *   'callback_api_key':   
     *   'default_lanhuage_id':   
     *   'default_lanhuage':
     */
    public function fetch_cmsPreferences()
    {
        $sql = "SELECT * FROM view_cmsPreferences;";
        return $this->query_db($sql);
    }

    /**
     * Fetch the id of a style given the name of the style
     *
     * @param string $name
     *  The name of the style.
     * @retval mixed
     *  The id of the style or false on failure
     */
    public function fetch_style_id_by_name($name)
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_STYLES, $name, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT * FROM styles WHERE name = :name;";
            $res = $this->query_db_first($sql, array(":name" => $name));
            $this->cache->set($key, $res);
            if (!$res) return false;
            return $res['id'];
        }
    }

    /**
     * Get values from table and retrun them in array text values for select options
     * Example call fetch_table_as_select_values('groups', 'id', array('name'),'WHERE id=:gid', array(":gid"=>3))
     * @param string $table_name
     * the name of the table that we want to fetch
     * @param string $value_column 
     * the name of the column which will be the value
     * @param array $text_columns_array
     * array with the columns that we want in the text; they are separated with ` - `
     * @param string $where_clause
     * where clause if we want to have some filtering
     * @param array $arguments
     * the arguments of the parameters in the wehere cluase
     * @retval array
     *  The array which can be used in the select style as items
     */
    public function fetch_table_as_select_values($table_name, $value_column, $text_columns_array, $where_clause = '', $arguments = array())
    {
        $sql = "SELECT " . $value_column . ',' . implode(',', $text_columns_array) . ' FROM ' . $table_name . ' ' . $where_clause;
        $res = $this->query_db($sql, $arguments);
        $arr = array();
        foreach ($res as $val) {
            $text = '';
            foreach ($text_columns_array as $key => $column) {
                if($text == ''){
                    $text = $text . $val[$column];
                }else{
                    $text = $text . ' - ' . $val[$column];
                }
            }
            array_push($arr, array("value" => $val[$value_column], "text" => $text));
        }
        return $arr;
    }

    /**
     * Get a list of languages and prepares the list such that it can be passed to a
     * list component.
     *
     * @retval array
     *  An array of items where each item has the following keys:
     *   'id':      The id of the language.
     *   'locale':   
     *   'language':   
     *   'csv_separator':
     */
    public function get_languages()
    {
        $res = array();
        foreach ($this->fetch_languages() as $language) {
            $res[] = array(
                "id" => $language["id"],
                "locale" => $language["locale"],
                "title" => $language["language"]                
            );
        }
        return $res;
    }

    /**
     * Getuser code
     * @retval string
     * return the user code if it is set
     */
    public function get_user_code()
    {
        if(isset($_SESSION['user_code'])){
            return $_SESSION['user_code'];
        }
        if ($_SESSION['id_user'] == 1){
            // no logged user, no code
            return false;
        }
        $res = $this->query_db_first('SELECT code
                                        FROM view_user_codes
                                        WHERE id = :id', array(':id' => $_SESSION['id_user']));
        if ($res && isset($res['code'])) {
            $_SESSION['user_code'] = $res['code'];
            return $res['code'];
        } else {
            return false;
        }
    }

    /**
     * Get pages from table pages
     * @param int $page_id
     * The page id, if it is -1 returns all pages
     * @param int $language_id
     * the language that we need page fields translated
     * @param string $filter 
     * sql filter if there are some
     * @param string $order_by 
     * sql ordering if there is some
     * @retval array
     * array with the returned page or pages
     */
    public function fetch_pages($page_id, $language_id, $filter = '', $order_by = '')
    {
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_PAGES, $page_id, [__FUNCTION__, $language_id, $this->get_default_language(), $filter, $order_by]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {    
            $sql = 'CALL get_page_fields(:page_id, :language_id, :default_language_id, :filter, :order_by)';
            $params = array(
                ":page_id" => $page_id,
                ":language_id" => $language_id,
                ":default_language_id" => $this->get_default_language(),
                ":filter" => $filter,
                ":order_by" => $order_by
            );
            if ($page_id == -1) {
                // return all
                $res = $this->query_db($sql, $params);
            } else {
                // return the page as single
                $res = $this->query_db_first($sql, $params);
            }
            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Get the info for the selected section
     * @param int $id
     * the section id
     * @retval object with the section info from DB
     */
    public function get_style_component_info($id)
    {        
        $key = $this->cache->generate_key($this->cache::CACHE_TYPE_SECTIONS, $id, [__FUNCTION__]);
        $get_result = $this->cache->get($key);
        if ($get_result !== false) {
            return $get_result;
        } else {
            $sql = "SELECT s.name, t.name AS type
            FROM styles AS s
            LEFT JOIN styleType AS t ON t.id = s.id_type
            LEFT JOIN sections AS sec ON sec.id_styles = s.id
            WHERE sec.id = :id";
            $res = $this->query_db_first($sql, array(":id" => $id));
            $this->cache->set($key, $res);
            return $res;
        }
    }

    /**
     * Return the default language if it is set in the preferences, otherwise set the default in config.
     */
    public function get_default_language()
    {
        if (isset($_SESSION['default_language_id'])) {
            return $_SESSION['default_language_id'];
        }
        $pref = $this->fetch_cmsPreferences();
        $default_language_id = !empty($pref) && $pref[0]['default_language_id'] ? $pref[0]['default_language_id'] : LANGUAGE;
        $_SESSION['default_language_id'] = $default_language_id;
        return $_SESSION['default_language_id'];
    }

    /**
     * Clear the cache, if no parameter is given it will clear all the cache. If parameters are given it will clear the cache based on their values
     * @param string $type = null
     * The type od the stored data - the types are defined as constants in the Cache class
     * @param int $id = null
     * the id of the object
     */
    public function clear_cache($type = null, $id = null)
    {
        $this->cache->clear_cache($type, $id);
    }

    /**
     * Get selfhelp translations as array
     * @retval array
     * return translations array for the selected language
     */
    public function get_global_values()
    {
        if (!isset($this->global_values)) {
            // check the database only once. If it is already assigned do not make a query and just returned the already assigned value
            $global_values_page = $this->fetch_page_info(SH_GLOBAL_VALUES);
            if(isset($global_values_page[PF_GLOBAL_VALUES])){
                try {
                    $this->global_values = json_decode($global_values_page[PF_GLOBAL_VALUES], true);
                } catch (\Throwable $th) {
                    $this->global_values = array();
                }
            }else{
                $this->global_values = array();
            }
        }
        if(!$this->global_values){
            $this->global_values = array();
        }
        return $this->global_values;
    }

    /**
     * Mark the characters of placeholders in values before they are inserted
     * into a template with replace_calced_values(). A template is interpolated
     * in several passes (entry values, global vars, @user, Global Values,
     * data_config); with the marks a value entered by a user (e.g. the text
     * `{{secret}}`) is never resolved by a later pass. Remove the marks with
     * unmark_interpolation_values() when all passes are done.
     *
     * @param array $values
     *  The values by their names, e.g. an entry record. Array values are
     *  JSON-encoded, like replace_calced_values() inserts them.
     * @retval array
     *  The values with marked placeholder characters.
     */
    public function mark_interpolation_values($values)
    {
        if (!is_array($values)) {
            return $values;
        }
        foreach ($values as $name => $value) {
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            if (is_string($value)) {
                $values[$name] = strtr($value, self::INTERPOLATION_MARKS);
            }
        }
        return $values;
    }

    /**
     * Turn the marks of mark_interpolation_values() back into the characters
     * the user entered.
     *
     * @param string|array $content
     *  The interpolated content.
     * @param array $chars
     *  The characters to restore, all if null.
     * @retval string|array
     *  The content with the original characters.
     */
    public function unmark_interpolation_values($content, $chars = null)
    {
        $marks = self::INTERPOLATION_MARKS;
        if ($chars !== null) {
            $marks = array_intersect_key($marks, array_flip($chars));
        }
        $marks = array_flip($marks);
        if (is_array($content)) {
            array_walk_recursive($content, function (&$value) use ($marks) {
                if (is_string($value)) {
                    $value = strtr($value, $marks);
                }
            });
            return $content;
        }
        return is_string($content) ? strtr($content, $marks) : $content;
    }

    /**
     * Turn a value into HTML that shows it as plain text: HTML, inline Markdown
     * (links, images, emphasis, code) and placeholders in it have no effect.
     * Used for `{{name|html}}`.
     *
     * @param string $value
     *  The value as entered.
     * @retval string
     *  The escaped value, for HTML text and quoted HTML attributes.
     */
    private function get_html_value($value)
    {
        return strtr(htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), self::PLAIN_TEXT_ENTITIES);
    }

    /**
     * Keep only harmless formatting of an HTML value. Used for
     * `{{name|safe_html}}`. The result is written new instead of removing bad
     * parts: only the tags of SAFE_HTML_TAGS are written, without their
     * attributes, and everything else is escaped text. So input that is parsed
     * in an unexpected way is shown as text and never becomes active.
     *
     * @param string $value
     *  The HTML as entered.
     * @retval string
     *  HTML with allowed tags only; every opened tag is closed.
     */
    private function get_safe_html($value)
    {
        // comments, and elements whose content is not text for a reader
        $value = preg_replace('~<!--.*?(?:-->|\z)|<(script|style|iframe|object|svg|math|template|noscript|textarea|title)\b.*?(?:</\1\s*>|\z)~is', '', $value);
        $parts = $value === null ? false : preg_split(
            '~<(/?)([a-z][a-z0-9]*+)((?:"[^"]*+"|\'[^\']*+\'|[^\'">])*+)>~i',
            $value,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );
        if ($parts === false) {
            return '';
        }
        $html = '';
        $open = array();
        // $parts: text, then "/" or "", tag name, attributes, text, ...
        for ($i = 0; $i < count($parts); $i += 4) {
            $html .= $this->get_html_value(html_entity_decode($parts[$i], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (!isset($parts[$i + 2])) {
                break;
            }
            $tag = strtolower($parts[$i + 2]);
            if (!in_array($tag, self::SAFE_HTML_TAGS, true)) {
                continue;
            }
            if ($tag === 'br' || $tag === 'hr') {
                $html .= '<' . $tag . '>';
            } elseif ($parts[$i + 1] === '/') {
                // an end tag without its start tag would close an element of the page
                if (in_array($tag, $open, true)) {
                    do {
                        $closed = array_pop($open);
                        $html .= '</' . $closed . '>';
                    } while ($closed !== $tag);
                }
            } else {
                $href = '';
                if ($tag === 'a' && preg_match('~\shref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))~i', $parts[$i + 3], $m)) {
                    $url = trim(html_entity_decode(end($m), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if (preg_match('~^(?:https?://|mailto:)~i', $url)) {
                        $href = ' href="' . $this->get_html_value($url) . '" target="_blank" rel="noopener noreferrer"';
                    }
                }
                $html .= '<' . $tag . $href . '>';
                $open[] = $tag;
            }
        }
        while ($open) {
            $html .= '</' . array_pop($open) . '>';
        }
        return $html;
    }

    /**
     * A plain text as HTML with its line breaks, used for `{{name|nl2br}}`.
     * Entities are decoded first: form values are stored HTML-encoded
     * (`&#039;`), and escaping them again would show the entity as text.
     * Everything is then escaped like `|html`; only the `<br>` are markup.
     *
     * @param string $value
     *  The plain text.
     * @retval string
     *  Escaped text with `<br>` for each line break.
     */
    private function get_text_with_breaks($value)
    {
        $text = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return str_replace(array("\r\n", "\r", "\n"), '<br>', $this->get_html_value($text));
    }

    /**
     * Replace the calculated values. `{{name}}` becomes the value;
     * `{{name|html}}` becomes the value escaped for HTML, for text entered by
     * users that is shown in a field with HTML (e.g. markdown);
     * `{{name|safe_html}}` keeps the formatting of an HTML value (e.g. of a
     * rich text editor) and removes everything that could run;
     * `{{name|nl2br}}` shows a plain text (e.g. of a textarea) in HTML with its
     * line breaks as `<br>`.
     * @param string or array $field_content
     * The value of the field contetn
     * @param array $calc_formula_values
     * the calculated variables with their value
     * @param bool $escape_controls
     * Escape newlines/control chars of string values as \n, \t, \uXXXX so the
     * result stays a valid JSON string literal, and add slashes to the values.
     * Pass false for Markdown and plain text: the values are inserted as they are (real
     * newlines, no backslash before quotes). Array content is always escaped.
     * @return string or array
     * Return the modified value of the field_content
     */
    public function replace_calced_values($field_content, $calc_formula_values, $escape_controls = true)
    {
        $is_array = false;
        if (is_array($field_content)) {
            $is_array = true;
            $field_content = json_encode($field_content);
        }
        $escape_controls = $escape_controls || $is_array;
        $field_content = preg_replace_callback('~{{({{)?(.*?)(}})?}}~s', function ($m) use ($calc_formula_values, $escape_controls) {
            // Extracting the variable name
            $res = trim(isset($m[2]) ? $m[2] : '');

            // Check if the variable name is not empty
            if (!empty($res)) {
                // Check if the variable exists in the $calc_formula_values array
                if (isset($calc_formula_values[$res])) {
                    // Check if the match has exactly four curly braces
                    if (isset($m[1]) && isset($m[3])) {
                        // Return the value of the variable enclosed with double curly braces
                        return '{{' . ($escape_controls ? addslashes($calc_formula_values[$res]) : $calc_formula_values[$res]) . '}}';
                    } else {
                        // Return the original pattern if the match doesn't have exactly four curly braces
                        return $m[0];
                    }
                } else {
                    // Return the original pattern if the variable is not found
                    return $m[0];
                }
            } else {
                // Return empty string if no variable name found
                return '';
            }
        }, $field_content);
        // $ is masked: preg_replace() would read $1 in a value as a reference. \ is masked too
        // without escaping; with escaping addslashes() has already doubled it.
        $to_replacement = static function ($value) use ($escape_controls) {
            return $escape_controls ? str_replace('$', '\\$', addslashes($value)) : addcslashes($value, '\\$');
        };
        try {
            foreach ($calc_formula_values as $var => $var_value) {
                foreach (array('html', 'safe_html', 'nl2br') as $format) {
                    $html_placeholder = '{{' . $var . '|' . $format . '}}';
                    if (strpos($field_content, $html_placeholder) === false) {
                        continue;
                    }
                    $html_value = is_array($var_value)
                        ? json_encode($var_value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        : trim($var_value ?? '');
                    if ($format === 'html') {
                        $html_value = $this->get_html_value($html_value);
                    } else if ($format === 'safe_html') {
                        $html_value = $this->get_safe_html($html_value);
                    } else {
                        $html_value = $this->get_text_with_breaks($html_value);
                    }
                    if ($escape_controls) {
                        // the field may be JSON text: escape like a JSON string, without the outer quotes
                        $html_value = substr(json_encode($html_value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), 1, -1);
                    }
                    $field_content = str_replace($html_placeholder, $html_value, $field_content);
                }
                if (is_array($var_value)) {
                    $field_content = preg_replace('#\{\{' . $var . '\}\}#s', $to_replacement(json_encode($var_value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), $field_content);
                } else if ($var) {
                    if ($var_value !== null) {
                        $var_value = trim($var_value);
                        if ($escape_controls) {
                            // Escape control chars that break JSON string literals.
                            // addslashes alone does not handle \t / other C0.
                            $var_value = preg_replace('/\r|\n/', '\n', $var_value);
                            $var_value = str_replace("\t", '\t', $var_value);
                            $var_value = preg_replace_callback(
                                '/[\x00-\x08\x0B\x0C\x0E-\x1F]/',
                                static function ($m) {
                                    return sprintf('\\u%04x', ord($m[0]));
                                },
                                $var_value
                            );
                        }
                    }
                    $field_content = preg_replace('#\{\{' . preg_quote($var, '#') . '\}\}#s', $to_replacement($var_value ?? ''), $field_content);
                }
            }
        } catch (\Throwable $th) {
            return $field_content;
        }
        return $is_array ? json_decode($field_content, true) : $field_content;
    }

    /**
     * Get the user selected language
     * @param $id_users
     * The id of the user
     * @return int
     * Return the saved language id or false if not found
     */
    public function get_user_language_id($id_users){
        $sql = "SELECT id_languages
                FROM users u                
                WHERE u.id = :uid";
        $res = $this->query_db_first($sql, array(
            ':uid' => $id_users
        ));
        return isset($res['id_languages']) ? $res['id_languages'] : false;
    }

    /**
     * Get the user last login date
     * @param $id_users
     * The id of the user
     * @return string
     * Return the last user login date
     */
    public function get_user_last_login_date($id_users){
        $sql = "SELECT COALESCE(last_login, 'never') AS last_login
                FROM users u                
                WHERE u.id = :uid";
        $res = $this->query_db_first($sql, array(
            ':uid' => $id_users
        ));
        return isset($res['last_login']) ? $res['last_login'] : false;
    }

    /**
     * Check if the settings are for anonymous_users
     * @return bool
     * Return the result
     */
    public function is_anonymous_users(){
        return $this->fetch_cmsPreferences()[0]['anonymous_users'];
    }

    /**
     * Retrieves the current Git version tag from the specified directory.
     *
     * @param string $dir The directory containing the Git repository.
     * @param string $git_command The command to execute to retrieve the Git version tag.
     * @return string|null The Git version tag if available, or null if not found.
     */
    public function get_git_version($dir, $git_command = 'git describe --tags')
    {
        if ($git_command == 'git describe --tags') {
            //change dir only here
            chdir($dir);
        }
        $version = shell_exec($git_command);
        if ($version) {
            $version = rtrim($version);
        }
        return $version ? $version : "unknown";
    }

    /**
    * Retrieves the user ID based on the provided user code.
    *
    * This method queries the database to find the user ID associated with the given
    * user code from the `view_user_codes` view. If a matching user code is found,
    * the corresponding user ID is returned. If no match is found, it returns `false`.
    *
    * @param string $user_code The unique user code to search for in the database.
    *
    * @return int|false Returns the user ID as an integer if found, or `false` if no match is found.
    */
    public function get_user_id($user_code)
    {
        $res = $this->query_db_first('SELECT id
                                        FROM view_user_codes
                                        WHERE code = :user_code', array(':user_code' => $user_code));
        if ($res && isset($res['id'])) {
            return $res['id'];
        } else {
            return false;
        }
    }

    /**
     * Retrieves global variables for use within the application.
     * @return array An array containing global variables such as user code, project, user name, keywords, and platform.
     */
    public function get_global_vars()
    {
        $user_name = $this->fetch_user_name();
        $user_code = $this->get_user_code();
        $user_email = $this->fetch_user_email();
        $global_vars = array(
                '@user_code' => $user_code,
                '@id_users' => $_SESSION['id_user'],
                '@project' => $_SESSION['project'],
                '@user' => $user_name,
                '@user_email' => $user_email,
                '__platform__' => (isset($_POST['mobile']) && $_POST['mobile']) ? pageAccessTypes_mobile : pageAccessTypes_web
            );
        return $global_vars;
    } 

}
?>
