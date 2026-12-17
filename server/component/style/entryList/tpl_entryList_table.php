<?php
/* This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/. */
?>
<table class="table entryList <?php echo $this->css; ?>"
       data-entry-page-length="<?php echo intval($this->page_length); ?>"
       data-entry-page-length-menu="<?php echo htmlspecialchars(implode(',', $this->page_length_menu), ENT_QUOTES, 'UTF-8'); ?>">
    <thead class="d-none">
        <tr>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php $this->output_list_row(); ?>
    </tbody>
</table>