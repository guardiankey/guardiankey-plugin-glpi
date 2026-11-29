<?php

include('../../../inc/includes.php');

global $DB, $CFG_GLPI;

// Only GLPI config admins may read or change this page (also forces login).
Session::checkRight('config', UPDATE);


if (isset($_POST['update_config'])) {

    $fields = [
        'orgid'       => $_POST['orgid'],
        'authgroupid' => $_POST['authgroupid'],
    ];
    // key/iv are never echoed back; blank field means "keep current value"
    if ($_POST['key'] !== '') {
        $fields['`key`'] = $_POST['key'];  // palavra reservada
    }
    if ($_POST['iv'] !== '') {
        $fields['iv'] = $_POST['iv'];
    }

    $DB->update('glpi_plugin_guardiankeyauth_configs', $fields, ['id' => 1]);

    Html::redirect($CFG_GLPI['root_doc'] . '/front/plugin.php');
    exit;
}


$csrf_token = '';
if (!empty($_SESSION['glpicsrftokens']) && is_array($_SESSION['glpicsrftokens'])) {
    foreach ($_SESSION['glpicsrftokens'] as $token => $expire) {
        if ($expire > time()) {
            $csrf_token = $token;
            break;
        }
    }
}


$config = $DB->request([
    'FROM'  => 'glpi_plugin_guardiankeyauth_configs',
    'LIMIT' => 1
])->current();

if (!$config) {
    $config = [
        'orgid'       => '',
        'authgroupid' => '',
        'key'         => '',
        'iv'          => ''
    ];
}


echo "<form method='post' action='config.php' id='form' class='form-class'>";
echo "<table class='tab_cadre' style='margin:auto; width:50%;'>";
echo "<tr><th colspan='2'>GuardianKey Configuration</th></tr>";

echo "<tr><td>Organization ID:</td><td><input type='text' name='orgid' value='" . htmlescape($config['orgid']) . "' style='width:100%'></td></tr>";
echo "<tr><td>AuthGroup ID:</td><td><input type='text' name='authgroupid' value='" . htmlescape($config['authgroupid']) . "' style='width:100%'></td></tr>";
$keep = "placeholder='(unchanged — leave blank to keep current value)'";
echo "<tr><td>Key:</td><td><input type='password' name='key' value='' autocomplete='off' $keep style='width:100%'></td></tr>";
echo "<tr><td>IV:</td><td><input type='password' name='iv' value='' autocomplete='off' $keep style='width:100%'></td></tr>";

echo "<tr><td colspan='2' class='center'>";
echo Html::submit(__('Save'), ['name' => 'update_config', 'class' => 'submit']);
echo "</td></tr>";

echo "</table>";

echo '<input type="hidden" name="_glpi_csrf_token" value="' . $csrf_token . '">';

echo "</form>";
