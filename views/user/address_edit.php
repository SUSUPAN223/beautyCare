<?php
// Address editing is handled in the modal on /user/addresses so that default-address OTP rules apply.
require_once BASE_PATH . '/app/helpers/functions.php';
require_login();
redirect('/user/addresses');