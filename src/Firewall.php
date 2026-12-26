<?php

namespace Nightmare;

class Firewall
{

    /**
     * Cấu hình ứng dụng
     *
     * @var array $config
     */
    private $config = [];

    /**
     * BOT cần bỏ qua
     *
     * @var string[] $excludes
     */
    private $excludes = [];

    public function __construct($config, $excludes = [])
    {
        $this->config = $config;

        if (empty($excludes)) {
            $this->excludes = [
                'Googlebot',
                'msnbot',
                'slurp',
                'fast-webcrawler',
                'Googlebot-Image',
                'teomaagent1',
                'directhit',
                'lycos',
                'ia_archiver',
                'gigabot',
                'whatuseek',
                'Teoma',
                'scooter',
                'Ask Jeeves',
                'slurp@inktomi',
                'gzip(gfe) (via translate.google.com)',
                'Mediapartners-Google',
                'crawler@alexa.com'
            ];
        } else {
            $this->excludes = $excludes;
        }

        $_SESSION['__nightmare_firewall_wait_allow'] = $this->config['wait_allow'];
        $this->run();
    }


    /**
     * Kiểm tra xem lưu được cookie hay không
     *
     * @return bool
     */
    private function checkCookie(): bool
    {
        if (setcookie('___FIREWALL_Check', md5('___FIREWALL'), time() + 360)) {
            if (isset($_COOKIE['___FIREWALL_Check'])) {
                return true;
            }
        }

        return false;
    }

    private function check2ndLayer(): void
    {
        $_SESSION['__nightmare_firewall_request_wait']   ??= 0;
        $_SESSION['__nightmare_firewall_request_bcount'] ??= 0;
        $_SESSION['__nightmare_firewall_blocked']        ??= false;

        if ($_SESSION['__nightmare_firewall_request_wait'] <= time()) {
            $_SESSION['__nightmare_firewall_request_bcount'] = 0;
            $_SESSION['__nightmare_firewall_request_wait']   = time() + 60;
            $_SESSION['__nightmare_firewall_blocked']        = '';
        }

        if ($_SESSION['__nightmare_firewall_blocked'] == 'ok') {
            require __DIR__ . '/../template/deny.php';
            exit;
        } else {
            $_SESSION['__nightmare_firewall_request_bcount']++;

            if ($_SESSION['__nightmare_firewall_request_bcount'] == $this->config['request_to_block_in_min']) {
                $_SESSION['__nightmare_firewall_blocked']      = 'ok';
                $_SESSION['__nightmare_firewall_request_wait'] = time() + 86400;

                require __DIR__ . '/../template/deny.php';
                exit;
            }
        }

        if ($this->config['2nd_layer'] == 1) {
            $_SESSION['__nightmare_firewall_penalty_count']          ??= 0;
            $_SESSION['__nightmare_firewall_wait_time']              ??= 0;
            $_SESSION['__nightmare_firewall_last_request_timestamp'] ??= 0;

            if ($_SESSION['__nightmare_firewall_penalty_count'] > $this->config['penalty_allow']) {
                if ($_SESSION['__nightmare_firewall_wait_time'] > time() - $this->config['wait_time']) {
                    $_SESSION['__nightmare_firewall_seconds'] = $this->config['wait_time'] - (time() - $_SESSION['__nightmare_firewall_wait_time']);

                    if ($_SESSION['__nightmare_firewall_seconds'] < 2) {
                        $_SESSION['__nightmare_firewall_penalty_count'] = 0;
                        unset($_SESSION['__nightmare_firewall_ready']);
                    }

                    // echo "<center><b style='color:red'>Multiple Requests have been directly targeted our forum, as the result the current access is temporarily restricted for ".$seconds." second(s)</b></center>";
                    require __DIR__ . '/../template/wait.php';
                    exit;
                }
            }

            if ((time() - $_SESSION['__nightmare_firewall_last_request_timestamp']) < 1) {
                $_SESSION['__nightmare_firewall_penalty_count'] += 1;
                $_SESSION['__nightmare_firewall_wait_time']     = time();
            }

            if ((time() - $_SESSION['__nightmare_firewall_last_request_timestamp']) > 2) {
                $_SESSION['__nightmare_firewall_penalty_count'] = 0;
            }

            $_SESSION['__nightmare_firewall_last_request_timestamp'] = time();
        }
    }

    private function run(): void
    {
        // Loại trừ BOT
        $exclude    = 0;
        $user_agent = $_SERVER['HTTP_USER_AGENT'];

        foreach ($this->excludes as $Agent) {
            if (strpos($user_agent, $Agent) !== false && !$this->checkCookie()) {
                $exclude++;
            }
        }

        // Nếu không phải BOT
        if ($exclude == 0) {
            $this->check2ndLayer();

            if (empty($_SESSION['__nightmare_firewall_ready'])) {
                if (!empty($_POST['firewall_firewall']) && !empty($_SESSION['__nightmare_firewall_temp'])) {
                    $Domain_Allowed = 0;
                    $user_refer     = $_SERVER['HTTP_REFERER'] ?? '';

                    foreach ($this->config['domains'] as $Domain) {
                        if (strpos($user_refer, $Domain) !== false) {
                            $Domain_Allowed++;
                        }
                    }

                    if ($Domain_Allowed > 0) {
                        $_SESSION['__nightmare_firewall_ready'] = 'ready';
                        header('Location: ' . $_POST['firewall_firewall']);
                    } else {
                        require __DIR__ . '/../template/deny.php';
                        exit;
                    }
                } else {
                    require __DIR__ . '/../template/default.php';
                    $_SESSION['__nightmare_firewall_temp'] = 1;
                    exit;
                }
            }
        }
    }
}
