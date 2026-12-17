<?php
/* This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/. */
?>
<?php
require_once __DIR__ . "/../StyleView.php";

/**
 * The view class of the asset select component.
 */
class EntryListView extends StyleView
{

    /* Private Properties *****************************************************/

    /**
     * If enabled, the children are loaded inside a table.
     */
    private $load_as_table;

    /**
     * Default DataTables page length for the table layout.
     */
    private $page_length;

    /**
     * Comma-separated DataTables page-length choices.
     */
    private $page_length_menu;

    /* Constructors ***********************************************************/

    /**
     * The constructor.
     *
     * @param object $model
     *  The model instance of the component.
     */
    public function __construct($model)
    {
        parent::__construct($model);
        $this->load_as_table = $this->model->get_db_field("load_as_table", false);
        $this->page_length_menu = $this->parse_page_length_menu(
            $this->model->get_db_field("page_length_menu", "10,25,50,100")
        );
        $this->page_length = $this->parse_page_length(
            $this->model->get_db_field("page_length", "10"),
            $this->page_length_menu
        );
        if (!in_array($this->page_length, $this->page_length_menu, true)) {
            $this->page_length_menu[] = $this->page_length;
        }
    }

    /* Private Methods ********************************************************/

    /**
     * Parse the CMS page-length menu. Invalid tokens are skipped.
     * Empty or unusable input falls back to the DataTables default menu.
     *
     * @param mixed $raw
     * @return int[]
     */
    private function parse_page_length_menu($raw)
    {
        $parts = preg_split('/[\s,;]+/', trim((string)$raw));
        $menu = array();
        if (is_array($parts)) {
            foreach ($parts as $part) {
                if ($part === '') {
                    continue;
                }
                if (!preg_match('/^[0-9]+$/', $part)) {
                    continue;
                }
                $n = intval($part);
                if ($n > 0 && $n <= 1000 && !in_array($n, $menu, true)) {
                    $menu[] = $n;
                }
            }
        }
        if (!$menu) {
            return array(10, 25, 50, 100);
        }
        return $menu;
    }

    /**
     * Parse the CMS default page length. Falls back to 10, or to the first
     * menu value when 10 is not in the menu and the configured value is invalid.
     *
     * @param mixed $raw
     * @param int[] $menu
     * @return int
     */
    private function parse_page_length($raw, $menu)
    {
        $raw = trim((string)$raw);
        if (preg_match('/^[0-9]+$/', $raw)) {
            $n = intval($raw);
            if ($n > 0 && $n <= 1000) {
                return $n;
            }
        }
        if (in_array(10, $menu, true)) {
            return 10;
        }
        return isset($menu[0]) ? intval($menu[0]) : 10;
    }

    /**
     * Render the list.
     */
    private function output_list_row()
    {
        foreach ($this->model->get_children() as $key => $child) {
            $entry_record = $child;
            require __DIR__ . "/tpl_entryList_row.php";
        }
    }

    /* Public Methods *********************************************************/

    /**
     * Render the template.
     */
    public function output_content()
    {
        $this->update_children();
        if ($this->load_as_table) {
            require __DIR__ . "/tpl_entryList_table.php";            
        } else {
            require __DIR__ . "/tpl_entryList_div.php";
        }
    }

    public function output_content_mobile()
    {        
        $this->update_children();
        return parent::output_content_mobile();
    }

    /**
     * Render the content of all children of this view instance as entries
     * @param array $entry_value
     * the data for the entry value
     */
    protected function output_children_entry($entry_record)
    {
        $entry_record->output_content();
    }
}
?>
