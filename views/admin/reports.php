<?php
require_head_admin();
redirect('/head-admin/reports' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));