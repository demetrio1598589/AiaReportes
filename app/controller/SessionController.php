<?php
namespace App\Controller;
use App\Models\SessionModel;
class SessionController {
    private $sessionModel;

    public function __construct() {
        $this->sessionModel = new SessionModel();
    }
    



}
?>
