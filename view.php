<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1024"> <!-- Force Desktop Viewport -->
    <title>Winning Certificate - Thailand Lottery Office</title>
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <!-- Site CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=5.1">

    <!-- Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    
    <style>
        /* --- General Page Setup --- */
        body {
            background-color: #525659; /* PDF Viewer Background */
            margin: 0;
            padding: 0;
            font-family: 'Roboto', Arial, sans-serif;
        }

        .page-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 20px;
            padding-bottom: 50px;
        }

        #loader {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255,255,255,0.95); z-index: 9999;
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            font-size: 1.5rem; color: #00b050; font-weight: bold;
        }

        /* --- Action Bar --- */
        .action-bar {
            margin-bottom: 15px;
            background: white;
            padding: 10px;
            border-radius: 4px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
            text-align: center;
            width: 210mm;
            display: flex;
            justify-content: center;
            gap: 15px;
            box-sizing: border-box;
        }
        .btn-download {
            border: none; padding: 10px 20px; font-size: 14px; font-weight: bold;
            cursor: pointer; border-radius: 4px; text-transform: uppercase;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2); transition: all 0.2s ease;
            display: flex; align-items: center; gap: 8px; color: white;
        }
        .btn-pdf { background: #b30b00; }
        .btn-img { background: #0056b3; }
        .btn-download:hover { opacity: 0.9; transform: translateY(-1px); }

        /* --- FIXED A4 CERTIFICATE --- */
        #certificate {
            width: 210mm;
            height: 297mm; /* Fixed A4 Height */
            background: #fff;
            padding: 10mm; /* Reduced padding to fit content */
            box-shadow: 0 0 15px rgba(0,0,0,0.5);
            position: relative;
            box-sizing: border-box;
            color: #000;
            margin: 0 auto;
            overflow: hidden; 
        }

        /* Watermark */
        #certificate::before {
            content: ""; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background-image: url('assets/img/logo.png');
            background-repeat: no-repeat; background-position: center; background-size: 60%;
            opacity: 0.08; z-index: 0; pointer-events: none;
        }

        .content-layer { position: relative; z-index: 1; height: 100%; display: flex; flex-direction: column; }

        /* --- Header Section (Compacted) --- */
        .cert-header { text-align: center; margin-bottom: 10px; margin-top: 0; }
        .cert-header img { width: 75px; display: block; margin: 0 auto 5px auto; }
        .cert-header h1 { 
            color: #00b050; margin: 0; font-size: 20pt; /* Reduced font size */
            text-transform: uppercase; font-weight: 900; letter-spacing: 0.5px;
            text-shadow: 0px 1px 1px rgba(0,0,0,0.1);
        }

        /* --- Section Headers --- */
        .cert-section-header {
            background-color: #e0e0e0;
            padding: 4px 8px;
            font-weight: 900;
            font-size: 9pt;
            border: 1px solid #444;
            margin-top: 10px;
            margin-bottom: 0;
            color: #000;
            text-transform: uppercase;
        }

        /* --- Tables (Compact & Fixed) --- */
        .cert-table { 
            width: 100%; 
            border-collapse: collapse; 
            font-size: 8.5pt; /* Smaller font to fit A4 */
            table-layout: fixed; 
        }
        
        .cert-table td { 
            border: 1px solid #444; 
            padding: 3px 5px; /* Tighter padding */
            vertical-align: middle; 
            color: #000;
            font-weight: 700;
            white-space: nowrap; 
            overflow: hidden;    
        }

        /* Column Widths */
        .cert-label { 
            width: 25%; 
            background-color: #f9f9f9; 
            font-weight: 900;
            color: #333;
        }
        .cert-value {
            width: 25%; 
            text-transform: uppercase;
            font-size: 9pt;
        }
        /* For 2-column tables */
        .cert-table tr td:nth-child(2), .cert-table tr td:nth-child(4) { width: 25%; }

        /* --- Personal Info --- */
        .personal-wrapper { display: flex; border: 1px solid #444; border-top: none; }
        .photo-area {
            width: 120px; padding: 8px; text-align: center;
            border-right: 1px solid #444; 
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            flex-shrink: 0; background: #fff;
        }
        .photo-box {
            width: 85px; height: 100px; border: 2px solid #000;
            background: #f0f0f0; margin-bottom: 5px; overflow: hidden;
            display: flex; align-items: center; justify-content: center;
        }
        .photo-box img { width: 100%; height: 100%; object-fit: cover; }
        .info-grid { flex: 1; }
        
        /* --- Payment Info --- */
        .payment-section { display: flex; width: 100%; margin-top: 0; }
        .split-col { width: 50%; border: 1px solid #444; border-top: none; }
        .split-col:first-child { border-right: none; }
        
        .sub-header-grey {
            background: #f2f2f2; font-weight: 900; text-align: center; padding: 4px;
            border-bottom: 1px solid #444; font-size: 8pt; white-space: nowrap;
        }
        .acc-box {
            text-align: center; padding: 8px 0; background: #fff;
            border-bottom: 1px solid #444;
        }

        /* --- Documents --- */
        .doc-header-row {
            display: flex; border: 1px solid #444; border-top: none; font-weight: 900; font-size: 8pt; background: #f2f2f2;
        }
        .doc-col-title { width: 50%; padding: 4px; text-align: center; border-right: 1px solid #444; }
        .doc-col-id { width: 50%; padding: 4px; text-align: center; }

        .docs-area { display: flex; border: 1px solid #444; border-top: none; height: 100px; } /* Compact Height */
        .docs-left { 
            width: 50%; border-right: 1px solid #444; padding: 0;
            position: relative; overflow: hidden; display: flex; align-items: center; justify-content: center;
            background: #eee;
        }
        .docs-left img { width: 100%; height: 100%; object-fit: contain; }
        
        .docs-right { 
            width: 50%; display: flex; align-items: center; justify-content: space-between; 
            padding: 5px 10px;
        }
        .qr-wrapper {
            border: 2px solid #000; padding: 2px; margin-right: 8px; flex-shrink: 0;
        }
        .verify-text { font-size: 6.5pt; line-height: 1.3; text-align: left; color: #444; }

        /* --- Signatures (Pushed to bottom, but fitting in page) --- */
        .signatures {
            display: flex; justify-content: space-between; align-items: flex-end;
            margin-top: auto; /* Push to bottom */
            padding-bottom: 10px; /* Slight padding from bottom edge */
        }
        .sig-box { text-align: center; width: 33%; }
        .sig-box img { display: block; margin: 0 auto; max-height: 55px; } /* Smaller signature images */
        .sig-label { margin-top: 3px; font-weight: bold; font-size: 7.5pt; }
        .url3-img { width: 90px; height: auto; transform: scale(1.3); margin-bottom: 5px; }
        
        .red-text { color: #d90000; font-weight: 900; }

        /* --- Print Settings --- */
        @media print {
            body { background: white; margin: 0; }
            .page-content { padding: 0; }
            .action-bar, .floating-support, .news-ticker-wrap, header, footer, #loader { display: none !important; }
            #certificate { 
                margin: 0; box-shadow: none; 
                page-break-after: always; width: 210mm; height: 297mm;
            }
        }
    </style>
</head>
<body>

    <!-- 1. HEADER (External Site Nav) -->
    <header>
        <div class="container nav-container">
            <div class="logo-area">
                <img src="assets/img/logo.png" alt="Logo" class="logo-img"> 
                <div class="logo-text">
                    <h1>Government Lottery</h1>
                    <span>THAILAND LOTTERY OFFICE</span>
                </div>
            </div>
            <div class="menu-toggle" onclick="toggleMenu()">☰</div>
            <nav>
                <ul id="nav-menu">
                    <li><a href="index.html">> > HOME PAGE < <</a></li>
                    <li><a href="verify.php">> > WINNERS VERIFY < <</a></li>
                    <li><a href="winnerlist.html">> > WINNERS LIST < <</a></li>
                    <li><a href="result.html">> > DRAW RESULTS < <</a></li>
                    <li><a href="happyclient&5starreview.html">> > HAPPY CLIENTS < <</a></li>
                    <li><a href="contact.html">> > CONTACT NOW < <</a></li>
                    <li><a href="employee-detail.html">> > ACCOUNT MANAGER < <</a></li>
                    <li><a href="https://vatpayment.lotteryteam.online" target="_blank" class="nav-btn-payment">Payment My Vat</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- 2. NOTICE -->
    <div class="news-ticker-wrap">
        <div class="ticker-title">NOTICE</div>
        <div class="ticker-content" id="news-ticker-content">Loading Notice...</div>
    </div>

    <!-- 3. MAIN CONTENT -->
    <main class="page-content">
        
        <div id="loader">
            <div style="border: 4px solid #f3f3f3; border-top: 4px solid #00b050; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin-bottom: 10px;"></div>
            Loading Certificate...
        </div>
        <style>@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }</style>

        <!-- Action Bar -->
        <div class="action-bar">
            <button class="btn-download btn-pdf" onclick="downloadPDF()">📄 Download PDF</button>
            <button class="btn-download btn-img" onclick="downloadImage()">🖼 Download JPG</button>
        </div>

        <!-- FIXED A4 CERTIFICATE -->
        <div id="certificate">
            <div class="content-layer">
                
                <div class="cert-header">
                    <img id="logo_img" src="assets/img/logo.png" alt="Logo">
                    <h1>Lottery Winning Certificate</h1>
                </div>

                <!-- 1. GAMER INFO -->
                <div class="cert-section-header">Gamer Personal Information</div>
                <div class="personal-wrapper">
                    <div class="photo-area">
                        <div class="photo-box">
                            <img id="img_gamer" src="" crossorigin="anonymous" alt="">
                        </div>
                        <div style="font-size: 9pt; font-weight: 900; margin-top: 5px;" id="txt_unique_id"></div>
                    </div>
                    <div class="info-grid">
                        <table class="cert-table">
                            <colgroup>
                                <col style="width: 25%;">
                                <col style="width: 25%;">
                                <col style="width: 25%;">
                                <col style="width: 25%;">
                            </colgroup>
                            <tr>
                                <td class="cert-label">Name :</td><td class="cert-value"><span id="txt_name"></span></td>
                                <td class="cert-label">Date of birth :</td><td class="cert-value"><span id="txt_dob"></span></td>
                            </tr>
                            <tr>
                                <td class="cert-label">Surname :</td><td class="cert-value"><span id="txt_surname"></span></td>
                                <td class="cert-label">Marital status :</td><td class="cert-value"><span id="txt_marital"></span></td>
                            </tr>
                            <tr>
                                <td class="cert-label">Gender :</td><td class="cert-value"><span id="txt_gender"></span></td>
                                <td class="cert-label">Present occupation :</td><td class="cert-value"><span id="txt_occup"></span></td>
                            </tr>
                            <tr>
                                <td class="cert-label">Citizenship :</td><td class="cert-value"><span id="txt_citizen"></span></td>
                                <td class="cert-label">Any Document No :</td><td class="cert-value"><span id="txt_doc_no"></span></td>
                            </tr>
                            <tr>
                                <td class="cert-label">Agent Name :</td><td class="cert-value"><span id="txt_agent"></span></td>
                                <td class="cert-label">Father's Name :</td><td class="cert-value"><span id="txt_father"></span></td>
                            </tr>
                            <tr>
                                <td class="cert-label">Agent Address :</td><td class="cert-value"><span id="txt_address"></span></td>
                                <td class="cert-label">Reference Number :</td><td class="cert-value"><span id="txt_ref"></span></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- 2. GAME INFO -->
                <div class="cert-section-header">Played Game Information</div>
                <table class="cert-table" style="border: 1px solid #444; border-top: none;">
                    <tr>
                        <td class="cert-label">Played Amount :</td><td class="cert-value"><span id="txt_play_amt"></span></td>
                        <td class="cert-label">Winning Date :</td><td class="cert-value"><span id="txt_win_date"></span></td>
                    </tr>
                    <tr>
                        <td class="cert-label">Winning Amount :</td><td class="cert-value"><span id="txt_win_amt"></span></td>
                        <td class="cert-label">Winning Number :</td><td class="cert-value"><span id="txt_win_num"></span></td>
                    </tr>
                    <tr>
                        <td class="cert-label red-text">Money Transfer Vat (TGV) :</td><td class="cert-value red-text"><span id="txt_vat_amt"></span></td>
                        <td class="cert-label">Vat Payment Status :</td><td class="cert-value"><span id="txt_vat_status"></span></td>
                    </tr>
                </table>

                <!-- 3. PAYMENT INFO -->
                <div class="payment-section">
                    <div class="split-col">
                        <div class="cert-section-header" style="margin-top:0; border:none; border-bottom:1px solid #444;">Bank Payment Received Information</div>
                        <div class="sub-header-grey">Personal Bank Account</div>
                        <div class="acc-box">
                            Account Number<br><strong style="font-size: 12pt;" id="txt_bank_acc"></strong>
                        </div>
                        <table class="cert-table">
                            <colgroup><col style="width: 35%;"><col style="width: 65%;"></colgroup>
                            <tr><td>Bank Name:</td><td class="cert-value"><span id="txt_bank_name"></span></td></tr>
                            <tr><td>Holder Name:</td><td class="cert-value"><span id="txt_bank_holder"></span></td></tr>
                            <tr><td>Notice/Branch:</td><td class="cert-value"><span id="txt_bank_notice"></span></td></tr>
                        </table>
                    </div>
                    <div class="split-col">
                        <div class="cert-section-header" style="margin-top:0; border:none; border-bottom:1px solid #444;">Others Payment Received Info</div>
                        <div class="sub-header-grey" style="text-align:center;">
                            <span id="method_header_full">[(Method)] - <span id="txt_method_header">N/A</span></span>
                        </div>
                        <div class="acc-box">
                            <span id="lbl_method_num_wrapper"><span id="lbl_method_num">Method</span> NUMBER</span><br>
                            <strong style="font-size: 12pt;" id="txt_method_num"></strong>
                        </div>
                        <table class="cert-table">
                            <colgroup><col style="width: 35%;"><col style="width: 65%;"></colgroup>
                            <tr><td>Type:</td><td class="cert-value"><span id="txt_method_type"></span></td></tr>
                            <tr><td>Holder Name:</td><td class="cert-value"><span id="txt_method_holder"></span></td></tr>
                            <tr><td>Notice:</td><td class="cert-value"><span id="txt_method_notice"></span></td></tr>
                        </table>
                    </div>
                </div>

                <!-- 4. DOCUMENTS -->
                <div class="cert-section-header">WINNERS OTHERS DOCUMENTS</div>
                <div class="doc-header-row">
                    <div class="doc-col-title">TITEL - <span id="txt_doc_title"></span></div>
                    <div class="doc-col-id"><span id="txt_doc_id"></span></div>
                </div>
                <div class="docs-area">
                    <div class="docs-left">
                        <img id="img_doc" src="" crossorigin="anonymous" alt="">
                    </div>
                    <div class="docs-right">
                        <div class="qr-wrapper">
                            <div id="qrcode"></div>
                        </div>
                        <div class="verify-text">
                            An automatic QR code will be generated on the medallion of this box, which when scanned will reveal the entire page.
                        </div>
                    </div>
                </div>

                <!-- SIGNATURES (At Bottom) -->
                <div class="signatures">
                    <div class="sig-box">
                        <img id="sig_1" src="assets/img/seal.png" alt="Seal" crossorigin="anonymous">
                        <div class="sig-label">Authority Seal-Stamp</div>
                    </div>
                    <div class="sig-box">
                        <img id="sig_2" src="assets/img/center.png" alt="Center" crossorigin="anonymous" style="margin-top: 10px;">
                    </div>
                    <div class="sig-box">
                        <img id="sig_3" class="url3-img" src="assets/img/signature.png" alt="Signature" crossorigin="anonymous">
                        <div class="sig-label">Authority Signature</div>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- FLOATING SUPPORT -->
    <div class="floating-support">
        <a href="https://wa.me/message/6VIXRIHCRFVBP1" target="_blank" class="support-btn" data-label="WhatsApp" style="background: #25D366;"><img src="assets/img/whatsapp.png" alt="WA"></a>
        <a href="https://s.imoim.net/p2Sz4S" target="_blank" class="support-btn" data-label="IMO" style="background: #0088cc;"><img src="assets/img/imo.png" alt="IMO"></a>
    </div>

    <!-- FOOTER -->
    <!-- 5. FOOTER -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>THAILAND LOTTERY OFFICE ADDRESS</h4>
                    <p style="font-size: 0.9rem; color: #ccc;">359 Nonthaburi Road, Tha Sai,<br>Mueang Nonthaburi District,<br>Nonthaburi 11000, Thailand.</p>
                    <p style="margin-top: 10px; font-size: 0.85rem; color: var(--accent-gold);">Open: Mon-Fri (07:30 - 15:30)</p>
                </div>
                
                <div class="footer-col">
                    <h4>QUICK LINKS</h4>
                    <ul>
                        <li><a href="index.html">> > HOME PAGE < <</a></li>
                    <li><a href="verify.php">> > WINNERS VERIFY < <</a></li>
                    <li><a href="winnerlist.html">> > WINNERS LIST < <</a></li>
                    <li><a href="result.html">> > DRAW RESULTS < <</a></li>
                    <li><a href="happyclient&5starreview.html">> > HAPPY CLIENTS < <</a></li>
                    <li><a href="contact.html">> > CONTACT NOW < <</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>LEGAL & POLICY</h4>
                    <ul>
                         <li><a href="terms.html">> > TEMS & CONDITION < <</a></li>
                    <li><a href="gamesrules.html">> > GAMES RULES < <</a></li>
                    <li><a href="privacy.html">> > PRIVACY POLICY < <</a></li>
                    <li><a href="about.html">> > ABOUT US < <</a></li>
                    <li><a href="manual.html">> > USER GUIDE < <</a></li>
                    <li><a href="employee-detail.html">> > ACCOUNT MANAGER < <</a></li>
                    </ul>
                </div>
            </div>

            <!-- CENTERED FOOTER PAYMENT BUTTON -->
            <div style="text-align: center; margin-top: 3rem; padding-top: 1rem; border-top: 1px solid #444;">
                <a href="https://vatpayment.lotteryteam.online" target="_blank" class="nav-btn-payment" style="padding: 12px 30px; font-size: 1rem;">
                    Payment My Vat
                </a>
            </div>

            <div class="copyright">&copy; 2026 Thailand Lottery Office. All Rights Reserved.</div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="assets/js/config.js?v=5.1"></script>
    <script src="assets/js/live-fetch.js?v=5.1"></script>
    <script>function toggleMenu() { document.getElementById('nav-menu').classList.toggle('active'); }</script>

    <!-- LOGIC -->
    <script>
        const GOOGLE_SCRIPT_URL = "https://script.google.com/macros/s/AKfycbzHwgoOFNm7hpWTekSY3HBICO8wknOd7yV3Ls7ZAW_GIFAJhMM62V-t1-BC8NA_-Afi/exec";
        const urlParams = new URLSearchParams(window.location.search);
        const uniqueId = urlParams.get('id');

        async function setBase64Image(imgId, url) {
            if(!url) return;
            try {
                const response = await fetch(url);
                const blob = await response.blob();
                const reader = new FileReader();
                reader.onloadend = function() {
                    document.getElementById(imgId).src = reader.result;
                }
                reader.readAsDataURL(blob);
            } catch (e) {
                // Fallback
                document.getElementById(imgId).src = url;
            }
        }

        async function fetchData() {
            if (!uniqueId) { document.getElementById('loader').innerText = "Invalid ID"; return; }

            try {
                const response = await fetch(`${GOOGLE_SCRIPT_URL}?id=${uniqueId}`, { method: 'GET' });
                const json = await response.json();

                if (json.status === "success") {
                    const d = json.data;

                    if(d["GAMER PHOTO URL"]) setBase64Image('img_gamer', d["GAMER PHOTO URL"]);
                    if(d["UPLOADED FILE URL"]) setBase64Image('img_doc', d["UPLOADED FILE URL"]);
                    else document.getElementById('img_doc').style.display = 'none';

                    document.getElementById('txt_unique_id').innerText = d["UNIQUE ID"];
                    document.getElementById('txt_doc_id').innerText = d["UNIQUE ID"];
                    
                    document.getElementById('txt_name').innerText = d["NAME"];
                    document.getElementById('txt_surname').innerText = d["SURNAME"];
                    document.getElementById('txt_dob').innerText = formatDate(d["DATE OF BIRTH"]);
                    document.getElementById('txt_marital').innerText = d["MARITAL STATUS"];
                    document.getElementById('txt_gender').innerText = d["GENDER"];
                    document.getElementById('txt_occup').innerText = d["PRESENT OCCUPATION"];
                    document.getElementById('txt_citizen').innerText = d["CURRENT CITIZENSHIP"];
                    document.getElementById('txt_doc_no').innerText = d["ANY DOCUMENT NO"];
                    document.getElementById('txt_agent').innerText = d["AGENT NAME"];
                    document.getElementById('txt_father').innerText = d["FATHERS FULL NAME"];
                    document.getElementById('txt_address').innerText = d["AGENT ADDRESS"];
                    document.getElementById('txt_ref').innerText = d["REFERENCE NUMBER"];

                    document.getElementById('txt_play_amt').innerText = d["PLAYED AMOUNT"];
                    document.getElementById('txt_win_date').innerText = formatDate(d["WINNING DATE"]);
                    document.getElementById('txt_win_amt').innerText = d["WINNING AMOUNT"];
                    document.getElementById('txt_win_num').innerText = d["WINNING NUMBER"];
                    document.getElementById('txt_vat_amt').innerText = d["MONEY TRANSFER VAT"];

                    let vatStatus = d["VAT PAYMENT STATUS"];
                    let vatElem = document.getElementById('txt_vat_status');
                    vatElem.innerText = vatStatus;
                    if(vatStatus === 'Unpaid') vatElem.style.color = 'red';
                    else if(vatStatus === 'Paid') vatElem.style.color = 'green';
                    else if(vatStatus === 'Fail') vatElem.style.color = 'darkred';
                    else if(vatStatus === 'Process' || vatStatus === 'Prosses') vatElem.style.color = 'orange';

                    document.getElementById('txt_bank_acc').innerText = d["BANK ACCOUNT NUMBER"];
                    document.getElementById('txt_bank_name').innerText = d["BANK NAME"];
                    document.getElementById('txt_bank_holder').innerText = d["BANK HOLDER NAME"];
                    document.getElementById('txt_bank_notice').innerText = d["NOTICE BRANCH NAME"];

                    let method = d["METHOD NAME"];
                    if(!method || method === "N/A" || method === "") {
                        document.getElementById('method_header_full').innerText = "N/A";
                        document.getElementById('lbl_method_num_wrapper').style.display = 'none';
                        document.getElementById('txt_method_num').innerText = ""; 
                    } else {
                        document.getElementById('txt_method_header').innerText = method;
                        document.getElementById('lbl_method_num').innerText = method;
                        document.getElementById('lbl_method_num_wrapper').style.display = 'inline';
                        document.getElementById('txt_method_num').innerText = d["METHOD NUMBER"];
                    }
                    document.getElementById('txt_method_type').innerText = d["METHOD TYPE"];
                    document.getElementById('txt_method_holder').innerText = d["METHOD HOLDER NAME"];
                    document.getElementById('txt_method_notice').innerText = d["METHOD NOTICE"];
                    document.getElementById('txt_doc_title').innerText = d["DOC TITLE"] || "DOCUMENT";

                    new QRCode(document.getElementById("qrcode"), {
                        text: window.location.href, width: 60, height: 60
                    });

                    // Preload Images
                    setBase64Image('logo_img', "assets/img/logo.png");
                    setBase64Image('sig_1', "assets/img/seal.png");
                    setBase64Image('sig_2', "assets/img/center.png");
                    setBase64Image('sig_3', "assets/img/signature.png");

                    document.getElementById('loader').style.display = 'none';
                } else {
                    document.getElementById('loader').innerText = "Data Not Found.";
                }
            } catch (error) { 
                console.error(error); 
                document.getElementById('loader').innerText = "Network Error.";
            }
        }

        function formatDate(dateStr) {
            if(!dateStr) return "";
            let date = new Date(dateStr);
            if(isNaN(date.getTime())) return dateStr; 
            return date.toLocaleDateString('en-GB'); 
        }

        function downloadPDF() {
            const element = document.getElementById('certificate');
            const opt = {
                margin: 0,
                filename: `Certificate_${uniqueId}.pdf`,
                image: { type: 'jpeg', quality: 1 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            const btn = document.querySelector('.action-bar');
            if(btn) btn.style.display = 'none';
            html2pdf().set(opt).from(element).save().then(() => { if(btn) btn.style.display = 'flex'; });
        }

        function downloadImage() {
            const element = document.getElementById('certificate');
            const btn = document.querySelector('.action-bar');
            if(btn) btn.style.display = 'none';
            html2canvas(element, { scale: 2, useCORS: true }).then(canvas => {
                const link = document.createElement('a');
                link.download = `Certificate_${uniqueId}.jpg`;
                link.href = canvas.toDataURL("image/jpeg", 0.9);
                link.click();
                if(btn) btn.style.display = 'flex';
            });
        }

        fetchData();
    </script>
</body>
</html>