<?php
require_once dirname(__FILE__) . '/../vendor/Facebook/vendor/autoload.php';

class Facebook
{
    private $fb;

    public function __construct($accessToken)
    {
        $this->fb = new \Facebook\Facebook([
            'app_id' => '1453216038335759',
            'app_secret' => 'b4ef6644c4c5d3a3cb2fcf7235849e79',
            'default_graph_version' => 'v18.0',
            'default_access_token' => $accessToken
        ]);
    }

    public function getUser()
    {
        $user = null;

        try {
            $response = $this->fb->get('/me?fields=id,name,email,link');
            $user = $response->getGraphUser();
        } catch (Exception $e) {
        }

        return $user;
    }
}