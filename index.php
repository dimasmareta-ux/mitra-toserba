<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user() && refresh_session_user()) {
    redirect(home_for_role());
}
redirect('login.php');
