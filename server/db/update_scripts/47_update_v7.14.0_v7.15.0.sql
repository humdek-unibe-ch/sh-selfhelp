START TRANSACTION;

-- Bump version only with a successful migration (same transaction as the updates).
UPDATE version
SET version = 'v7.15.0';

-- ---------------------------------------------------------------------------
-- Image style: viewer, download, caption, and page links such as
-- `?file_path=upload/...`. Existing image sections stay unchanged: the new
-- flags default to off. Clear the SelfHelp cache after this script.
-- ---------------------------------------------------------------------------

INSERT IGNORE INTO `fields` (`name`, `id_type`, `display`)
VALUES ('open_in_viewer', get_field_type_id('checkbox'), 0);

INSERT IGNORE INTO `fields` (`name`, `id_type`, `display`)
VALUES ('allow_download', get_field_type_id('checkbox'), 0);

INSERT IGNORE INTO `fields` (`name`, `id_type`, `display`)
VALUES ('show_caption', get_field_type_id('checkbox'), 0);

INSERT IGNORE INTO `fields` (`name`, `id_type`, `display`)
VALUES ('viewer_group', get_field_type_id('text'), 0);

INSERT INTO `styles_fields` (`id_styles`, `id_fields`, `default_value`, `help`)
VALUES (get_style_id('image'), get_field_id('open_in_viewer'), '0',
    'If enabled, a click opens the image in a viewer on the same page. Previous and next move through the other viewer images on the page that share the same viewer group.')
ON DUPLICATE KEY UPDATE help = VALUES(help), default_value = VALUES(default_value);

INSERT INTO `styles_fields` (`id_styles`, `id_fields`, `default_value`, `help`)
VALUES (get_style_id('image'), get_field_id('allow_download'), '0',
    'If enabled, a download link for the same image source is shown under the image.')
ON DUPLICATE KEY UPDATE help = VALUES(help), default_value = VALUES(default_value);

INSERT INTO `styles_fields` (`id_styles`, `id_fields`, `default_value`, `help`)
VALUES (get_style_id('image'), get_field_id('show_caption'), '0',
    'If enabled and the title is set, the title is shown under the image. The title stays the hover text either way.')
ON DUPLICATE KEY UPDATE help = VALUES(help), default_value = VALUES(default_value);

INSERT INTO `styles_fields` (`id_styles`, `id_fields`, `default_value`, `help`)
VALUES (get_style_id('image'), get_field_id('viewer_group'), '',
    'Viewer images with the same group form one gallery. Leave empty for one gallery per page.')
ON DUPLICATE KEY UPDATE help = VALUES(help), default_value = VALUES(default_value);

UPDATE `styles_fields`
SET `help` = 'The image source. Use the asset file name, an http(s) URL, a site path starting with /, or a page link such as ?file_path=upload/... for a file stored by a survey.'
WHERE `id_styles` = get_style_id('image') AND `id_fields` = get_field_id('img_src');

COMMIT;


