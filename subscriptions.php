<?php
// helpers for managing newsletter subscribers stored in CSV

function load_subscribers() {
    $file = __DIR__ . '/subscribers.csv';
    $subs = [];
    if (!file_exists($file)) return $subs;
    if (($h = fopen($file,'r')) !== false) {
        $hdr = fgetcsv($h);
        while (($row = fgetcsv($h)) !== false) {
            if (!$hdr) continue;
            $assoc = array_combine($hdr, $row);
            if ($assoc) $subs[] = $assoc;
        }
        fclose($h);
    }
    return $subs;
}

function save_subscribers($subs) {
    $file = __DIR__ . '/subscribers.csv';
    $hdr = ['email','date','status','token'];
    if (($h = fopen($file,'w')) !== false) {
        fputcsv($h, $hdr);
        foreach ($subs as $s) {
            fputcsv($h, [
                $s['email'] ?? '',
                $s['date'] ?? '',
                $s['status'] ?? '',
                $s['token'] ?? ''
            ]);
        }
        fclose($h);
    }
}

function generate_token() {
    return bin2hex(random_bytes(16));
}

function find_subscriber_by_email($email) {
    $subs = load_subscribers();
    foreach ($subs as $i=>$s) {
        if (strcasecmp($s['email'], $email) === 0) {
            return [$i,$s];
        }
    }
    return [null,null];
}

function find_subscriber_by_token($token) {
    $subs = load_subscribers();
    foreach ($subs as $i=>$s) {
        if (!empty($s['token']) && hash_equals($s['token'], $token)) {
            return [$i,$s];
        }
    }
    return [null,null];
}

function add_or_update_subscriber($email) {
    list($idx,$s) = find_subscriber_by_email($email);
    $subs = load_subscribers();
    if ($idx !== null) {
        // already present; update status/token
        $subs[$idx]['status'] = 'pending';
        $subs[$idx]['token'] = generate_token();
        $subs[$idx]['date'] = date('Y-m-d H:i:s');
    } else {
        $subs[] = [
            'email'=>$email,
            'date'=>date('Y-m-d H:i:s'),
            'status'=>'pending',
            'token'=>generate_token()
        ];
    }
    save_subscribers($subs);
    return $subs[$idx ?? count($subs)-1];
}

function confirm_subscriber($token) {
    list($idx,$s) = find_subscriber_by_token($token);
    if ($idx === null) return false;
    $subs = load_subscribers();
    $subs[$idx]['status'] = 'confirmed';
    // keep token so unsubscribe link still works
    save_subscribers($subs);
    return true;
}

function unsubscribe_by_token($token) {
    list($idx,$s) = find_subscriber_by_token($token);
    if ($idx === null) return false;
    $subs = load_subscribers();
    // remove entry
    array_splice($subs, $idx, 1);
    save_subscribers($subs);
    return true;
}

function unsubscribe_by_email($email) {
    list($idx,$s) = find_subscriber_by_email($email);
    if ($idx === null) return false;
    $subs = load_subscribers();
    array_splice($subs, $idx, 1);
    save_subscribers($subs);
    return true;
}

function list_subscribers($onlyConfirmed = false) {
    $subs = load_subscribers();
    if ($onlyConfirmed) {
        return array_filter($subs, function($s){ return ($s['status'] ?? '') === 'confirmed'; });
    }
    return $subs;
}
