<?php 
include 'koneksi.php';
include 'fetch_data.php';
include_once 'categories.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Terms & Conditions - Sora Janten</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Terms and Conditions" name="keywords">
    <meta content="Terms and Conditions" name="description">

    <link href="img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700;900&display=swap" rel="stylesheet"> 
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>

<body>
<?php include 'partials/header.php'; ?>

<div class="container-fluid py-4">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="mb-4">
                    <h1 class="mb-3">Terms & Conditions</h1>
                    <p class="text-muted">Last updated: March 5, 2026</p>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">1. Agreement to Terms</h2>
                    <p>By accessing and using the Sora Janten website, you accept and agree to be bound by the terms and provision of this agreement. If you do not agree to abide by the above, please do not use this service.</p>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">2. Use License</h2>
                    <p>Permission is granted to temporarily download one copy of the materials (information or software) on Sora Janten's website for personal, non-commercial transitory viewing only. This is the grant of a license, not a transfer of title, and under this license you may not:</p>
                    <ul class="ml-3">
                        <li>Modify or copy the materials</li>
                        <li>Use the materials for any commercial purpose or for any public display (commercial or non-commercial)</li>
                        <li>Attempt to decompile or reverse engineer any software contained on the website</li>
                        <li>Remove any copyright or other proprietary notations from the materials</li>
                        <li>Transfer the materials to another person or "mirror" the materials on any other server</li>
                    </ul>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">3. Disclaimer</h2>
                    <p>The materials on Sora Janten's website are provided on an 'as is' basis. Sora Janten makes no warranties, expressed or implied, and hereby disclaims and negates all other warranties including, without limitation, implied warranties or conditions of merchantability, fitness for a particular purpose, or non-infringement of intellectual property or other violation of rights.</p>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">4. Limitations</h2>
                    <p>In no event shall Sora Janten or its suppliers be liable for any damages (including, without limitation, damages for loss of data or profit, or due to business interruption) arising out of the use or inability to use the materials on Sora Janten's website, even if Sora Janten or an authorized representative has been notified orally or in writing of the possibility of such damage.</p>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">5. Accuracy of Materials</h2>
                    <p>The materials appearing on the Sora Janten website could include technical, typographical, or photographic errors. Sora Janten does not warrant that any of the materials on its website are accurate, complete, or current. While we strive to provide accurate information, Sora Janten may make corrections at any time without notice.</p>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">6. Links</h2>
                    <p>Sora Janten has not reviewed all of the sites linked to its website and is not responsible for the contents of any such linked site. The inclusion of any link does not imply endorsement by Sora Janten of the site. Use of any such linked website is at the user's own risk.</p>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">7. Modifications</h2>
                    <p>Sora Janten may revise these terms of service for its website at any time without notice. By using this website, you are agreeing to be bound by the then current version of these terms of service.</p>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">8. Governing Law</h2>
                    <p>These terms and conditions are governed by and construed in accordance with the laws of Indonesia, and you irrevocably submit to the exclusive jurisdiction of the courts in that location.</p>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">9. User Conduct</h2>
                    <p>When using our website, you agree not to:</p>
                    <ul class="ml-3">
                        <li>Post or transmit abusive, obscene, or harmful content</li>
                        <li>Attempt to gain unauthorized access to our systems</li>
                        <li>Engage in spam or phishing activities</li>
                        <li>Violate any applicable laws and regulations</li>
                        <li>Infringe upon the intellectual property rights of others</li>
                    </ul>
                </div>

                <div class="bg-light p-4 rounded mb-4">
                    <h2 class="h4 mb-3">10. Contact Information</h2>
                    <p>If you have any questions about these Terms & Conditions, please contact us at:</p>
                    <p>
                        <strong>Email:</strong> hello@sorajanten.com<br>
                        <strong>Address:</strong> Jl. Cendrawasih II No. 88, Bandung, Jawa Barat<br>
                        <strong>Phone:</strong> (+62) 811 223 3344
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>

<a href="#" class="btn btn-dark back-to-top"><i class="fa fa-angle-up"></i></a>

<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
<script src="css/style.css"></script>

</body>
</html>
