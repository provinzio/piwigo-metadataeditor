<!-- Metadata Editor : Batch Manager global action -->
<div id="metadataeditorBox">
  <fieldset>
    <legend>{'Metadata fields'|@translate}</legend>
    <p class="ME_hint">{'Leave a field empty to keep it unchanged for all selected photos.'|@translate}</p>

    <label for="me_title">{'Title'|@translate}</label>
    <input type="text" id="me_title" name="me_title" size="40">

    <br>
    <label for="me_description">{'Description'|@translate}</label>
    <input type="text" id="me_description" name="me_description" size="40">

    <br>
    <label for="me_author">{'Author'|@translate}</label>
    <input type="text" id="me_author" name="me_author" size="40">

    <br>
    <label for="me_keywords">{'Keywords'|@translate}</label>
    <input type="text" id="me_keywords" name="me_keywords" size="40" placeholder="{'comma separated'|@translate}">
  </fieldset>

  <fieldset>
    <legend>{'Timestamp'|@translate}</legend>

    <p>
      <label>
        <input type="radio" name="me_date_mode" value="none" checked="checked">
        {'Do not change timestamp'|@translate}
      </label>
    </p>

    <p>
      <label>
        <input type="radio" name="me_date_mode" value="absolute">
        {'Set to a fixed date/time'|@translate}
      </label>
      <input type="text" name="me_date_absolute" placeholder="YYYY:MM:DD HH:MM:SS">
    </p>

    <p>
      <label>
        <input type="radio" name="me_date_mode" value="relative">
        {'Shift relative to the current timestamp'|@translate}
      </label>
      <select name="me_date_sign">
        <option value="+">+</option>
        <option value="-">-</option>
      </select>
      <input type="number" name="me_date_amount" min="0" step="1" value="1" size="4">
      <select name="me_date_unit">
        {html_options options=$ME_units selected='hours'}
      </select>
    </p>

    <p class="ME_hint">{'The timestamp is applied to all date/time fields of the file (EXIF, IPTC, XMP) and then re-synchronized into the Piwigo database.'|@translate}</p>
  </fieldset>

  <fieldset>
    <legend>{'Options'|@translate}</legend>
    <label>
      <input type="checkbox" name="me_backup" value="1" {if $ME_backup_default}checked="checked"{/if}>
      {'Keep a backup copy of the original file (*_original)'|@translate}
    </label>
  </fieldset>
</div>
