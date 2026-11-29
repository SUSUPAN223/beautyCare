<?php
require_head_admin();
redirect('/head-admin/logs' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));