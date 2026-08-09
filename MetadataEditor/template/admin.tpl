<div class="titrePage">
  <h2>{'Metadata Editor'|@translate}</h2>
</div>

{if $ME_test_result}
  <div class="{if $ME_test_result.success}infos{else}errors{/if}">
    {$ME_test_result.message|escape:'html'}
  </div>
{/if}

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

  <fieldset>
    <legend>{'Defaults'|@translate}</legend>
    <label>
      <input type="checkbox" name="backup_default" value="1" {if $ME_backup_default}checked="checked"{/if}>
      {'Pre-check "keep a backup copy" in the Batch Manager form by default'|@translate}
    </label>
  </fieldset>

  <p>
    <input type="hidden" name="pwg_token" value="{$PWG_TOKEN}">
    <input class="submit" type="submit" name="me_save_settings" value="{'Save Settings'|@translate}">
  </p>
</form>

<fieldset>
  <legend>{'IPTC synchronization'|@translate}</legend>

  {if $ME_use_iptc}
    <p class="infos">{'IPTC synchronization is enabled: title, description, author and keywords written by Metadata Editor will be imported into the Piwigo database.'|@translate}</p>
  {else}
    <p class="errors">{'IPTC synchronization is currently disabled in Piwigo. Metadata Editor will still write title, description, author and keywords to the files, but Piwigo will not import them into the database until this is enabled.'|@translate}</p>
    <form method="post" action="{$F_ACTION}">
      <input type="hidden" name="pwg_token" value="{$PWG_TOKEN}">
      <input class="submit" type="submit" name="me_enable_iptc" value="{'Enable IPTC synchronization'|@translate}">
    </form>
  {/if}

  <p class="ME_hint">{'Timestamps are read from EXIF by default and always sync into Piwigo, independently of this setting.'|@translate}</p>
</fieldset>
