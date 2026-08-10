<div class="titrePage">
  <h2>{'Metadata Editor'|@translate}</h2>
</div>

{if $ME_test_result}
  <div class="{if $ME_test_result.success}infos{else}errors{/if}">
    {$ME_test_result.message|escape:'html'}
  </div>
{/if}

<p class="ME_hint">
  {'Metadata Editor uses the Piwigo database as the source of truth: changes are saved in Piwigo first and then written back into the original files with exiftool. No Piwigo synchronization option needs to be enabled.'|@translate}
</p>

<form method="post" action="{$F_ACTION}">
  <fieldset>
    <legend>{'exiftool'|@translate}</legend>

    <p>
      <label for="exiftool_path">{'Path to the exiftool executable'|@translate}</label><br>
      <input type="text" id="exiftool_path" name="exiftool_path" size="50" value="{$ME_exiftool_path|escape:'html'}">
      <input type="submit" name="me_test_exiftool" value="{'Test'|@translate}">
    </p>

    <p class="ME_hint">
      {'If exiftool is available in the server PATH, "exiftool" (default) is enough. Otherwise enter the full path, e.g. /usr/bin/exiftool or C:\Tools\exiftool.exe'|@translate}
    </p>
  </fieldset>

  <p>
    <input type="hidden" name="pwg_token" value="{$PWG_TOKEN}">
    <input class="submit" type="submit" name="me_save_settings" value="{'Save Settings'|@translate}">
  </p>
</form>
