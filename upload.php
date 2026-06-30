<?php
// ফাইল নাম: upload.php
header('Content-Type: application/json');

// আপনার ডোমেইন নাম (শেষে স্ল্যাশ রাখবেন না)
$base_url = "https://lotteryteam.online";
$target_dir = "uploads/";

if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

$response = array();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['file'])) {
        $file = $_FILES['file'];
        // ফাইলের নাম ইউনিক করা হচ্ছে
        $filename = time() . '_' . basename($file['name']);
        $target_file = $target_dir . $filename;
        
        $check = getimagesize($file["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($file["tmp_name"], $target_file)) {
                // সফল হলে আপনার ডোমেইনের ফুল লিংক রিটার্ন করবে
                $fullUrl = $base_url . "/" . $target_file;
                
                $response['status'] = 'success';
                $response['url'] = $fullUrl;
            } else {
                $response['status'] = 'error';
                $response['message'] = 'ফাইল আপলোড ফোল্ডারে মুভ করা যায়নি।';
            }
        } else {
            $response['status'] = 'error';
            $response['message'] = 'ফাইলটি সঠিক ইমেজ নয়।';
        }
    } else {
        $response['status'] = 'error';
        $response['message'] = 'কোনো ফাইল পাওয়া যায়নি।';
    }
} else {
    $response['status'] = 'error';
    $response['message'] = 'ভুল রিকোয়েস্ট মেথড।';
}

echo json_encode($response);
?>