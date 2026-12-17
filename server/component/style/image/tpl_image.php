<?php
/* This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/. */
?>
<figure id="section-<?php echo intval($this->id_section); ?>" class="sh-image <?php echo $css_esc; ?>">
<?php if ($open_in_viewer) { ?>
    <a class="sh-image__open" href="<?php echo $url_esc; ?>"
       data-sh-image-open
       data-viewer-group="<?php echo $group_esc; ?>"
       data-caption="<?php echo $title_esc; ?>"
       data-download-name="<?php echo $download_name_esc; ?>"
       data-label-close="<?php echo $label_close_esc; ?>"
       data-label-prev="<?php echo $label_prev_esc; ?>"
       data-label-next="<?php echo $label_next_esc; ?>"
       data-label-download="<?php echo $label_download_esc; ?>"
       data-allow-download="<?php echo $allow_download ? '1' : '0'; ?>">
        <img src="<?php echo $url_esc; ?>" class="<?php echo htmlspecialchars($fluid, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo $alt_esc; ?>" title="<?php echo $title_esc; ?>"<?php
            if ($this->width !== '') {
                echo ' width="' . $width_esc . '"';
            }
            if ($this->height !== '') {
                echo ' height="' . $height_esc . '"';
            }
        ?>>
    </a>
<?php } else { ?>
    <img src="<?php echo $url_esc; ?>" class="<?php echo htmlspecialchars($fluid, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo $alt_esc; ?>" title="<?php echo $title_esc; ?>"<?php
        if ($this->width !== '') {
            echo ' width="' . $width_esc . '"';
        }
        if ($this->height !== '') {
            echo ' height="' . $height_esc . '"';
        }
    ?>>
<?php } ?>
<?php if ($show_caption) { ?>
    <figcaption class="sh-image__caption"><?php echo $title_esc; ?></figcaption>
<?php } ?>
<?php if ($allow_download) { ?>
    <a class="sh-image__download" href="<?php echo $url_esc; ?>" download="<?php echo $download_name_esc; ?>"><?php echo $label_download_esc; ?></a>
<?php } ?>
</figure>
