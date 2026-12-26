<?php

namespace Nightmare;

class Firewall
{
    /** @var string[] */
    private array $domains = [];
    private bool $second_layer = true;
    private int $wait_time = 20;
    private int $penalty_allow = 5;
    private int $request_to_block_in_min = 200;
    private int $wait_allow = 3000;

    /** @var string[] */
    private array $excludes = [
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
        'crawler@alexa.com',
    ];

    public function get_domains(): array
    {
        return $this->domains;
    }

    public function set_domains(array $domains): void
    {
        $this->domains = $domains;
    }

    public function get_second_layer(): bool
    {
        return $this->second_layer;
    }

    public function set_second_layer(bool $second_layer): void
    {
        $this->second_layer = $second_layer;
    }

    public function get_wait_time(): int
    {
        return $this->wait_time;
    }

    public function set_wait_time(int $wait_time): void
    {
        $this->wait_time = $wait_time;
    }

    public function get_penalty_allow(): int
    {
        return $this->penalty_allow;
    }

    public function set_penalty_allow(int $penalty_allow): void
    {
        $this->penalty_allow = $penalty_allow;
    }

    public function get_request_to_block_in_min(): int
    {
        return $this->request_to_block_in_min;
    }

    public function set_request_to_block_in_min(int $request_to_block_in_min): void
    {
        $this->request_to_block_in_min = $request_to_block_in_min;
    }

    public function get_wait_allow(): int
    {
        return $this->wait_allow;
    }

    public function set_wait_allow(int $wait_allow): void
    {
        $this->wait_allow = $wait_allow;
    }

    public function get_excludes(): array
    {
        return $this->excludes;
    }

    public function set_excludes(array $excludes): void
    {
        $this->excludes = $excludes;
    }

    /**
     * Kiểm tra xem lưu được cookie hay không
     *
     * @return bool
     */
    private function check_cookie(): bool
    {
        if (setcookie('___FIREWALL_Check', md5('___FIREWALL'), time() + 360)) {
            if (isset($_COOKIE['___FIREWALL_Check'])) {
                return true;
            }
        }

        return false;
    }

    private function check_second_layer(): void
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

            if ($_SESSION['__nightmare_firewall_request_bcount'] == $this->request_to_block_in_min) {
                $_SESSION['__nightmare_firewall_blocked']      = 'ok';
                $_SESSION['__nightmare_firewall_request_wait'] = time() + 86400;

                require __DIR__ . '/../template/deny.php';
                exit;
            }
        }

        if ($this->second_layer) {
            $_SESSION['__nightmare_firewall_penalty_count']          ??= 0;
            $_SESSION['__nightmare_firewall_wait_time']              ??= 0;
            $_SESSION['__nightmare_firewall_last_request_timestamp'] ??= 0;

            if ($_SESSION['__nightmare_firewall_penalty_count'] > $this->penalty_allow) {
                if ($_SESSION['__nightmare_firewall_wait_time'] > time() - $this->wait_time) {
                    $_SESSION['__nightmare_firewall_seconds'] = $this->wait_time
                        - (time() - $_SESSION['__nightmare_firewall_wait_time']);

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

    public function run(): void
    {
        $_SESSION['__nightmare_firewall_wait_allow'] = $this->wait_allow;

        // Loại trừ BOT
        $exclude    = 0;
        $user_agent = $_SERVER['HTTP_USER_AGENT'];

        foreach ($this->excludes as $agent) {
            if (strpos($user_agent, $agent) !== false && !$this->check_cookie()) {
                $exclude++;
            }
        }

        // Nếu không phải BOT
        if ($exclude == 0) {
            $this->check_second_layer();

            if (empty($_SESSION['__nightmare_firewall_ready'])) {
                if (!empty($_POST['firewall_firewall']) && !empty($_SESSION['__nightmare_firewall_temp'])) {
                    $domain_allowed = 0;
                    $user_refer     = $_SERVER['HTTP_REFERER'] ?? '';

                    foreach ($this->domains as $domain) {
                        if (strpos($user_refer, $domain) !== false) {
                            $domain_allowed++;
                        }
                    }

                    if ($domain_allowed > 0) {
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
