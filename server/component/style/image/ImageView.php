<?php
/* This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/. */
?>
<?php
require_once __DIR__ . "/../StyleView.php";

/**
 * The view class of the image style component.
 * This style component allows to display image sources.
 */
class ImageView extends StyleView
{
    /* Private Properties *****************************************************/

    /**
     * DB field 'title' (empty string).
     * The title of the figure. This is displayed when hovering over the figure.
     * With show_caption it is also the caption under the image.
     */
    private $title;

    /**
     * DB field 'img_src' (empty string).
     * Asset name, http(s) URL, site path, or a page link such as
     * `?file_path=upload/...`. If left empty, or if the value is not an
     * allowed source, the figure is not rendered.
     */
    private $img_src;

    /**
     * DB field 'alt' (empty string).
     * The string to be displayed if the file is not found.
     */
    private $alt;

    /**
     * DB field 'is_fluid' (true).
     * If set to true the class img-fluid is assigned to the image.
     */
    private $is_fluid;

    /**
     * DB field 'width'
     * The width of the image
     */
    private $width;

    /**
     * DB field 'height'
     * The height of the image
     */
    private $height;

    /**
     * DB field 'open_in_viewer' (false).
     * If set, a click opens the image in a viewer on the same page.
     */
    private $open_in_viewer;

    /**
     * DB field 'allow_download' (false).
     * If set, a download link for the same source is shown.
     */
    private $allow_download;

    /**
     * DB field 'show_caption' (false).
     * If set and title is not empty, title is shown under the image.
     */
    private $show_caption;

    /**
     * DB field 'viewer_group' (empty string).
     * Viewer images with the same group are one gallery. Empty = one gallery per page.
     */
    private $viewer_group;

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
        $this->title = $this->model->get_db_field("title");
        $this->img_src = $this->model->get_db_field("img_src");
        $this->height = $this->model->get_db_field("height");
        $this->width = $this->model->get_db_field("width");
        $this->alt = $this->model->get_db_field("alt");
        $this->is_fluid = $this->model->get_db_field("is_fluid", true);
        $this->open_in_viewer = $this->flag_on($this->model->get_db_field("open_in_viewer", 0));
        $this->allow_download = $this->flag_on($this->model->get_db_field("allow_download", 0));
        $this->show_caption = $this->flag_on($this->model->get_db_field("show_caption", 0));
        $this->viewer_group = (string)$this->model->get_db_field("viewer_group", "");
    }

    /* Private Methods ********************************************************/

    /**
     * Checkbox fields are stored as "1" / "0". "0" is a non-empty string, so
     * it must not be treated as true.
     *
     * @param mixed $value
     * @return bool
     */
    private function flag_on($value)
    {
        return $value === true || $value === 1 || $value === '1';
    }

    /**
     * Turn an img_src value into a URL the browser can load.
     *
     * @param string $src
     * @param string $asset_prefix
     *  ASSET_PATH on the web, ASSET_FOLDER for the mobile payload
     * @return string
     *  Empty when the value is not an allowed source
     */
    private function resolve_url($src, $asset_prefix)
    {
        $src = trim((string)$src);
        if ($src === '') {
            return '';
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $src) || strpos($src, '..') !== false || strpos($src, '\\') !== false) {
            return '';
        }
        if (filter_var($src, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string)parse_url($src, PHP_URL_SCHEME));
            return ($scheme === 'http' || $scheme === 'https') ? $src : '';
        }
        // Page link on the current URL, e.g. a SurveyJS upload `?file_path=upload/...`.
        if ($src[0] === '?') {
            return $src;
        }
        // Site path. Protocol-relative `//host/...` is not a site path.
        if ($src[0] === '/' && (strlen($src) === 1 || $src[1] !== '/')) {
            return $src;
        }
        // Asset file name. A colon would be a scheme such as javascript:.
        if (strpos($src, ':') !== false) {
            return '';
        }
        return $asset_prefix . '/' . $src;
    }

    /**
     * File name offered by the download link.
     *
     * @param string $url
     * @return string
     */
    private function download_name($url)
    {
        $name = $this->title !== '' ? $this->title : $this->alt;
        if ($name === '') {
            $path = (string)parse_url($url, PHP_URL_PATH);
            $query = (string)parse_url($url, PHP_URL_QUERY);
            $name = $path !== '' ? basename($path) : basename($query);
        }
        $name = str_replace(array('"', "\r", "\n", '/', '\\'), '', $name);
        return $name !== '' ? $name : 'image';
    }

    /**
     * Viewer and download labels for the session language. de-CH uses German.
     *
     * @return array
     */
    private function labels()
    {
        $locale = strtolower((string)($_SESSION['user_language_locale'] ?? 'en'));
        if (strpos($locale, 'de') === 0) {
            return array(
                'close' => 'Schliessen',
                'prev' => 'Vorheriges Bild',
                'next' => 'Nächstes Bild',
                'download' => 'Bild herunterladen',
            );
        }
        return array(
            'close' => 'Close',
            'prev' => 'Previous image',
            'next' => 'Next image',
            'download' => 'Download image',
        );
    }

    /**
     * Escape a value for an HTML attribute or text node.
     *
     * @param string $value
     * @return string
     */
    private function escape($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /* Public Methods *********************************************************/

    /**
     * Render the style view.
     */
    public function output_content()
    {
        if ($this->img_src == "") {
            return;
        }
        $url = $this->resolve_url($this->img_src, ASSET_PATH);
        if ($url === '') {
            return;
        }
        $fluid = $this->is_fluid ? "img-fluid" : "";
        $labels = $this->labels();
        $download_name = $this->download_name($url);
        $url_esc = $this->escape($url);
        $alt_esc = $this->escape($this->alt);
        $title_esc = $this->escape($this->title);
        $css_esc = $this->escape($this->css);
        $width_esc = $this->escape($this->width);
        $height_esc = $this->escape($this->height);
        $group_esc = $this->escape($this->viewer_group);
        $download_name_esc = $this->escape($download_name);
        $label_close_esc = $this->escape($labels['close']);
        $label_prev_esc = $this->escape($labels['prev']);
        $label_next_esc = $this->escape($labels['next']);
        $label_download_esc = $this->escape($labels['download']);
        $open_in_viewer = $this->open_in_viewer;
        $allow_download = $this->allow_download;
        $show_caption = $this->show_caption && $this->title !== '';
        require __DIR__ . "/tpl_image.php";
    }

    public function output_content_mobile()
    {
        $style = parent::output_content_mobile();
        $url = $this->img_src === '' ? '' : $this->resolve_url($this->img_src, ASSET_FOLDER);
        if (!isset($style['source']) || !is_array($style['source'])) {
            $style['source'] = array();
        }
        $style['source']['content'] = $url;
        $style['open_in_viewer'] = array('content' => $this->open_in_viewer ? '1' : '0');
        $style['allow_download'] = array('content' => $this->allow_download ? '1' : '0');
        $style['show_caption'] = array('content' => $this->show_caption ? '1' : '0');
        $style['viewer_group'] = array('content' => $this->viewer_group);
        return $style;
    }

}
?>
