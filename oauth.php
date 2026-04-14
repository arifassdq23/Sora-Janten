<?php
/**
 * Simple OAuth handler for Google and Facebook.
 *
 * Usage:
 * - Redirect user from login page to oauth.php?provider=google (or facebook)
 * - After permission, provider will redirect back with ?code=
 * - This script exchanges the code for an access token and retrieves
 *   basic profile information (email, name).
 * - It then creates/updates a local user record in users.csv and logs them in.
 *
 * NOTE: To work locally you will need to register a "Web" application at the
 * provider portal and configure redirect URI accordingly (http://localhost/...).
 * Facebook often requires an internet-accessible callback (use ngrok).
 */

include 'koneksi.php';
include 'fetch_data.php';
include 'config_oauth.php';

session_start();

$provider = $_GET['provider'] ?? '';
if ($provider !== 'google') {
    die('Unsupported provider');
}

function save_social_user($username, $name) {
    // append if not exists
    $file = __DIR__ . '/users.csv';
    $exists = false;
    if (file_exists($file)) {
        if (($h = fopen($file,'r')) !== false) {
            $hdr = fgetcsv($h);
            while (($row = fgetcsv($h)) !== false) {
                if (isset($row[0]) && $row[0] === $username) { $exists = true; break; }
            }
            fclose($h);
        }
    }
    if (!$exists) {
        $h = fopen($file,'a');
        if (filesize($file) === 0) {
            fputcsv($h,['username','password','name','email']);
        }
        fputcsv($h,[$username,'', $name,'']);
        fclose($h);
    }
}

if (isset($_GET['code'])) {
    // handle callback
    if ($provider === 'google') {
        // exchange code for token
        $tokenUrl = 'https://oauth2.googleapis.com/token';
        $post = [
            'code'=>$_GET['code'],
            'client_id'=>GOOGLE_CLIENT_ID,
            'client_secret'=>GOOGLE_CLIENT_SECRET,
            'redirect_uri'=>GOOGLE_REDIRECT_URI,
            'grant_type'=>'authorization_code'
        ];
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL,$tokenUrl);
        curl_setopt($ch, CURLOPT_POST,true);
        curl_setopt($ch, CURLOPT_POSTFIELDS,http_build_query($post));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER,true);
        $resp = curl_exec($ch);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        // Debug logging
        error_log("OAuth Response: " . $resp);
        if ($curl_error) error_log("Curl Error: " . $curl_error);
        
        $data = json_decode($resp,true);
        if (isset($data['access_token'])) {
            $token = $data['access_token'];
            $info = file_get_contents('https://www.googleapis.com/oauth2/v1/userinfo?access_token='.$token);
            $info = json_decode($info,true);
            if ($info && isset($info['id'])) {
                $username = 'google_'.$info['id'];
                $name = $info['name'] ?? $info['email'];
                save_social_user($username,$name);
                $_SESSION['logged_in']=true;
                $_SESSION['username']=$username;
                $_SESSION['name']=$name;
                header('Location: dashboard.php');
                exit;
            }
        } else {
            error_log("OAuth Error Response: " . json_encode($data));
            die('OAuth Error: ' . ($data['error_description'] ?? $data['error'] ?? 'Unknown error'));
        }
    } else {
        // facebook
        $tokenUrl = 'https://graph.facebook.com/v13.0/oauth/access_token';
        $tokenUrl .= '?client_id=' . FACEBOOK_APP_ID . '&redirect_uri=' . urlencode(FACEBOOK_REDIRECT_URI);
        $tokenUrl .= '&client_secret=' . FACEBOOK_APP_SECRET . '&code=' . $_GET['code'];
        $resp = file_get_contents($tokenUrl);
        $data = json_decode($resp,true);
        if (isset($data['access_token'])) {
            $token=$data['access_token'];
            $info = file_get_contents('https://graph.facebook.com/me?fields=id,name,email&access_token='.$token);
            $info = json_decode($info,true);
            if ($info && isset($info['id'])) {
                $username = 'fb_'.$info['id'];
                $name = $info['name'] ?? '';
                save_social_user($username,$name);
                $_SESSION['logged_in']=true;
                $_SESSION['username']=$username;
                $_SESSION['name']=$name;
                header('Location: dashboard.php');
                exit;
            }
        }
    }
    die('Login failed');
} else {
    // redirect to provider auth URL (only Google)
    $auth = 'https://accounts.google.com/o/oauth2/v2/auth?response_type=code'
          . '&client_id=' . urlencode(GOOGLE_CLIENT_ID)
          . '&redirect_uri=' . urlencode(GOOGLE_REDIRECT_URI)
          . '&scope=' . urlencode('openid email profile');
    header('Location: '.$auth);
    exit;
}

?>