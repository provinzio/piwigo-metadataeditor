<!-- Metadata Editor : Batch Manager global action -->
<div id="metadataeditorBox">
  <fieldset>
    <legend>{'Metadata fields'|@translate}</legend>
    <p class="ME_hint">{'Leave a field empty to keep it unchanged for all selected photos.'|@translate}</p>

    <label for="me_title">{'Title'|@translate}</label>
    <input type="text" id="me_title" name="me_title" size="40" value="{$ME_values.title|escape:'html'}">

    <br>
    <label for="me_description">{'Description'|@translate}</label>
    <input type="text" id="me_description" name="me_description" size="40" value="{$ME_values.description|escape:'html'}">

    <br>
    <label for="me_author">{'Author'|@translate}</label>
    <input type="text" id="me_author" name="me_author" size="40" value="{$ME_values.author|escape:'html'}">

    <br>
    <label for="me_keywords">{'Keywords'|@translate}</label>
    <input type="text" id="me_keywords" name="me_keywords" size="40" value="{$ME_values.keywords|escape:'html'}" placeholder="{'comma separated'|@translate}">
  </fieldset>

  <fieldset>
    <legend>{'Timestamp'|@translate}</legend>

    <p>
      <label>
        <input type="radio" name="me_date_mode" value="none"{if $ME_values.date_mode == 'none'} checked="checked"{/if}>
        {'Do not change timestamp'|@translate}
      </label>
    </p>

    <p>
      <label>
        <input type="radio" name="me_date_mode" value="absolute"{if $ME_values.date_mode == 'absolute'} checked="checked"{/if}>
        {'Set to a fixed date/time'|@translate}
      </label>
      <input type="datetime-local" name="me_date_absolute" step="1" value="{$ME_values.date_absolute|escape:'html'}">
    </p>

    <p>
      <label>
        <input type="radio" name="me_date_mode" value="relative"{if $ME_values.date_mode == 'relative'} checked="checked"{/if}>
        {'Shift relative to the current timestamp'|@translate}
      </label>
      <select name="me_date_sign">
        <option value="+"{if $ME_values.date_sign == '+'} selected="selected"{/if}>+</option>
        <option value="-"{if $ME_values.date_sign == '-'} selected="selected"{/if}>-</option>
      </select>
      <input type="number" name="me_date_amount" min="1" step="1" value="{$ME_values.date_amount|escape:'html'}">
      <select name="me_date_unit">
        {html_options options=$ME_units selected=$ME_values.date_unit}
      </select>
    </p>

    <p class="ME_hint">{'The change is applied to the capture dates of the file (DateTimeOriginal, CreateDate, ModifyDate) and then re-synchronized into the Piwigo database.'|@translate}</p>
  </fieldset>

  <fieldset>
    <legend>{'Options'|@translate}</legend>

    <p>
      <label>
        <input type="checkbox" name="me_preview" value="1"{if $ME_values.preview} checked="checked"{/if}>
        {'Preview only (no file is modified)'|@translate}
      </label>
      <span class="ME_hint">{'Shows the resulting timestamp for every photo before anything is written.'|@translate}</span>
    </p>

    <p>
      <label>
        <input type="checkbox" name="me_backup" value="1"{if $ME_values.backup} checked="checked"{/if}>
        {'Keep a backup copy of the original file (*_original)'|@translate}
      </label>
    </p>
  </fieldset>
</div>

{footer_script}
(function() {
  var box = document.getElementById('metadataeditorBox');
  if (!box) return;

  var radios = box.querySelectorAll('input[name="me_date_mode"]');
  var absoluteInput = box.querySelector('input[name="me_date_absolute"]');
  var relativeInputs = [
    box.querySelector('select[name="me_date_sign"]'),
    box.querySelector('input[name="me_date_amount"]'),
    box.querySelector('select[name="me_date_unit"]')
  ];

  function refresh() {
    var mode = 'none';
    radios.forEach(function(radio) {
      if (radio.checked) mode = radio.value;
    });

    absoluteInput.disabled = (mode !== 'absolute');
    relativeInputs.forEach(function(input) {
      input.disabled = (mode !== 'relative');
    });
  }

  radios.forEach(function(radio) {
    radio.addEventListener('change', refresh);
  });

  refresh();
})();
{/footer_script}
