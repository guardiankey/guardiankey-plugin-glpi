<?php

function plugin_guardiankeyauth_install() {
    global $DB;

    $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_guardiankeyauth_configs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `orgid` VARCHAR(64),
        `authgroupid` VARCHAR(64),
        `key` TEXT,
        `iv` TEXT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $DB->doQuery($query);

    // Insert config default (single line table)
    $DB->doQuery("INSERT INTO `glpi_plugin_guardiankeyauth_configs` (`orgid`, `authgroupid`, `key`, `iv`)
                VALUES ('', '', '', '')");

    $file = GLPI_ROOT . "/front/login.php";

   // Verify if exists GK_BEGIN_BLOCK in file, to avoid duplicate insertions
   $content_check = file_get_contents($file);
   if (strpos($content_check, '// GK_BEGIN_BLOCK') !== false) {
      return true;
   }

    if (is_writable($file)) {

      // Create a backup of the original file, with date and time and extension .php to avoid execution
      copy($file, $file . '.bak_' . date('Ymd_His') . '.php');

      $content = file_get_contents($file);

      $pre_block = '// GK_BEGIN_BLOCK
      if (isset($_SESSION["namfield"]) && isset($_POST[$_SESSION["namfield"]])) {
         $username = $_POST[$_SESSION["namfield"]];
      } elseif (isset($_POST["login_name"]) ) {
         $username = $_POST["login_name"];
      } else {

         $fielda_key = null;
         try{
            foreach (array_keys($_POST) as $key) {
               if (strpos($key, "fielda") === 0) {
                  $fielda_key = $key;
                  break;
               }
            }
         } catch (Exception $e) {
            $fielda_key = null;
         }

         if ($fielda_key !== null) {
            $username = $_POST[$fielda_key];
         } else {
            $username = "ERROR_NO_USERNAME";
         }
      }
      require_once("../plugins/guardiankeyauth/guardiankeyauth.class.php");
      $GK = new PluginGuardianKeyAuth();
// GK_END_BLOCK
';

      $ok_block_begin = '// GK_BEGIN_BLOCK

         try {
            if( $username != "ERROR_NO_USERNAME" ) {
               $gk_return = $GK->checkAccess($username,"0");
            }else{
               $gk_return = "PASS";
            }
         } catch (Exception $e) {
            $gk_return = "ERROR";
         }

         if ($gk_return == "BLOCK") {
';
      $ok_block_end = '
            exit();
         }
// GK_END_BLOCK
';

      $nok_block = '
// GK_BEGIN_BLOCK
      try{
         if( $username != "ERROR_NO_USERNAME" ) {
            $GK->checkAccess($username,"1");
         }
      } catch (Exception $e) {
         // Handle exception if needed
      }
// GK_END_BLOCK';

      $content = preg_replace(
      '/([^\r\n]+\$auth->login\(.*\) {\n)(.*?)} else {(.*?)}/si', 
      $pre_block.'$1'.$ok_block_begin.'$3'.$ok_block_end.'$2} else {'.$nok_block.'$3}', 
      $content
      );

      file_put_contents($file, $content);
    }
    return true;
}

function plugin_guardiankeyauth_uninstall() {
   global $DB;
   $DB->doQuery("DROP TABLE IF EXISTS `glpi_plugin_guardiankeyauth_configs`");

   $file = GLPI_ROOT . "/front/login.php";

   if (is_writable($file) && file_exists($file)) {
      $content = file_get_contents($file);
      $content = preg_replace(
      '|// GK_BEGIN_BLOCK(.*?)// GK_END_BLOCK|si', 
      '', 
      $content
      );
      file_put_contents($file, $content);
   }
    return true;
}

