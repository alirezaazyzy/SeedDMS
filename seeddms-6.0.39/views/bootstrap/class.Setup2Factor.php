<?php
/**
 * Implementation of Setup2Factor view
 *
 * @category   DMS
 * @package    SeedDMS
 * @license    GPL 2
 * @version    @version@
 * @author     Uwe Steinmann <uwe@steinmann.cx>
 * @copyright  Copyright (C) 2016 Uwe Steinmann
 * @version    Release: @package_version@
 */

/**
 * Include classes for 2-factor authentication
 */
require "vendor/autoload.php";

use RobThree\Auth\TwoFactorAuth;
//use RobThree\Auth\Providers\Qr\BaconQrCodeProvider;
use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;

/**
 * Class which outputs the html page for ForcePasswordChange view
 *
 * @category   DMS
 * @package    SeedDMS
 * @author     Markus Westphal, Malcolm Cowe, Uwe Steinmann <uwe@steinmann.cx>
 * @copyright  Copyright (C) 2016 Uwe Steinmann
 * @version    Release: @package_version@
 */
class SeedDMS_View_Setup2Factor extends SeedDMS_Theme_Style {

	function js() { /* {{{ */
		header('Content-Type: application/javascript; charset=UTF-8');
?>
function checkForm()
{
	msg = new Array();

	if($("#currentpwd").val() == "") msg.push("<?php printMLText("js_no_pwd");?>");
	if($("#pwd").val() == "") msg.push("<?php printMLText("js_no_pwd");?>");
	if($("#pwd").val() != $("#pwdconf").val()) msg.push("<?php printMLText("js_pwd_not_conf");?>");
	if (msg != "") {
  	noty({
  		text: msg.join('<br />'),
  		type: 'error',
      dismissQueue: true,
  		layout: 'topRight',
  		theme: 'defaultTheme',
			_timeout: 1500,
  	});
		return false;
	}
	else
		return true;
}

$(document).ready( function() {
	$('body').on('submit', '#form1', function(ev){
		if(checkForm()) return;
		ev.preventDefault();
	});
	$('body').on('submit', '#form2', function(ev){
		ev.preventDefault();
		$.post("../op/op.Setup2Factor.php", $('#form2').serialize(), function(response) {
			noty({
				text: response.message,
				type: response.success === true ? 'success' : 'error',
				dismissQueue: true,
				layout: 'topRight',
				theme: 'defaultTheme',
				timeout: 1500,
			});
		}, "json");
	});
});
<?php
	} /* }}} */

	function show() { /* {{{ */
		$dms = $this->params['dms'];
		$user = $this->params['user'];
		$sitename = $this->params['sitename'];

		$this->htmlStartPage(getMLText("2_factor_auth"), "forcepasswordchange");
		$this->globalNavigation();
		$this->contentStart();
		$this->pageNavigation(getMLText("my_account"), "my_account");
		$this->contentHeading(getMLText('2_factor_auth'));
		$this->infoMsg(getMLText('2_factor_auth_info'));
		$this->rowStart();
		$this->columnStart(6);
		$this->contentHeading(getMLText('2_factor_auth_new_secret'));

		/* BaconQrCodeProvider requires imagick
			$tfa = new TwoFactorAuth(new BaconQrCodeProvider());
		 */
		$tfa = new TwoFactorAuth(new EndroidQrCodeProvider());
		$oldsecret = $user->getSecret();
		$secret = $tfa->createSecret();
?>
<form class="form-horizontal" action="../op/op.Setup2Factor.php" method="post" id="form1" name="form1">
<?php
		$this->formField(
			getMLText('2_factor_auth_secret'),
			array(
				'element'=>'input',
				'type'=>'text',
				'name'=>'secret',
				'class'=>'secret',
				'value'=>htmlspecialchars($secret),
				'required'=>true
			)
		);
		$this->formField(
			getMLText('2_factor_auth_qrcode'),
			'<img src="'.$tfa->getQRCodeImageAsDataUri($user->getLogin(), $secret).'">'
		);
		$this->formSubmit(getMLText('submit_2_factor_auth'));
?>
</form>
<?php
		if($oldsecret) {
			$this->columnEnd();
			$this->columnStart(6);
			$this->contentHeading(getMLText('2_factor_auth_current_secret'));
			$this->formField(
				getMLText('2_factor_auth_secret'),
				htmlspecialchars($oldsecret)
			);
			$this->formField(
				getMLText('2_factor_auth_qrcode'),
				'<img src="'.$tfa->getQRCodeImageAsDataUri($user->getLogin(), $oldsecret).'">'
			);
?>
<form class="form-horizontal" action="../op/op.Setup2Factor.php" method="post" id="form2" name="form2">
<input type="hidden" name="action" value="test" />
<?php
		$this->formField(
			getMLText('2_factor_auth'),
			array(
				'element'=>'input',
				'type'=>'text',
				'name'=>'code',
				'value'=>'',
				'required'=>true
			)
		);
		$this->formSubmit(getMLText('submit_2_factor_auth_test'));
?>
</form>
<form style="display: inline-block; margin-top: 20px;" method="post" action="../op/op.Setup2Factor.php" >
<?php echo createHiddenFieldWithKey('removesecret'); ?>
<input type="hidden" name="action" value="removesecret">
<?php $this->formSubmit('<i class="fa fa-remove"></i> '.getMLText('2_factor_rm_secret'),'','','danger');?>
<input type="checkbox" name="confirm" value="1"> <?= getMLText('2_factor_rm_secret_confirm') ?>
</form>
<?php
		}

		$this->columnEnd();
		$this->rowEnd();
		$this->contentEnd();
		$this->htmlEndPage();
	} /* }}} */
}
