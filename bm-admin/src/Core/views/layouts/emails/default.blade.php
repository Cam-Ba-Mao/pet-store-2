<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta charset="UTF-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
        <title>{{ $subject }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
        <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
        <style type="text/css">
            body, 
            center,
            #bodyTable,
            #bodyCell {
                margin: 0;
                border: 0;
                padding: 0;
                width: 100%;
                height: 100%;
                background: #C9C9C9;
            }
            img {
                border: 0;
                height: 0;
                outline: none;
                display: block;
                max-width: 100%;
                text-decoration: none;
            }

            table {
                border-collapse: collapse;
            }

            table img {
                height: auto;
            }

            a,
            a[href^="tel"],
            a[href^="sms"],
            a[href^="mailto"] {
                color: inherit;
                text-decoration: none;
            }

            p,
            a,
            li,
            td,
            body,
            table {
                -ms-text-size-adjust: 100%;
                -webkit-text-size-adjust: 100%;
            }

            h1,
            h2,
            h3,
            h4 {
                margin: 0;
                padding: 0;
                display: block;
                font-weight: 700;
                font-style: normal;
            }

            h1 {
                font-size: 28px;
                line-height: 130%;
            }

            h2 {
                font-size: 24px;
                line-height: 140%;
            }

            h3 {
                font-size: 20px;
                line-height: 140%;
            }

            h4 {
                font-size: 18px;
                line-height: 150%;
            }

            b,
            strong {
                font-weight: 700;
            }

            .mcnImage,
            .mcnButton {
                display: block;
            }

            .mcnImage {
                max-width: 100%;
            }

            .mcnHidden {
                display: none !important;
            }

            .blueLink,
            .blueLink * {
                text-decoration: none !important;
            }

            .mobileDisplay {
                display: none;
            }

            .faux-absolute {
                max-height: 0;
                opacity: 0.999;
                position: relative;
            }

            .mcnDividerBlock {
                table-layout: fixed !important;
            }

            .mcnTextContent,
            .mcnTextContent p {
                color: #000000;
                font-size: 14px;
                font-weight: 400;
                line-height: 22px;
                font-style: normal;
                font-family: 'Roboto', Arial, Helvetica, sans-serif;
            }

            .mcnTextContent a {
                color: inherit;
                font-size: inherit;
                font-style: inherit;
                font-weight: inherit;
                line-height: inherit;
                font-family: inherit;
            }

            #templateHeader,
            #templateBody,
            #templateFooter,
            #templateContainer {
                border-top: 0;
                border-bottom: 0;
            }

            #bodyTable,
            #templateContainer {
                margin: 0 auto;
                max-width: 640px;
            }

            h1,
            h2,
            h3,
            h4,
            p,
            span,
            strong,
            .mcnTextContent {
                word-break: break-word;
                font-family: 'Roboto', Arial, Helvetica, sans-serif;
            }

            .footerUnsubscribe {
                display: none !important;
            }

            /* BEGIN CUSTOM CSS */

            /* global styles */
            #templateContainer {}

            /* header styles */
            .headerContainer {}

            .headerContainer{
                background: linear-gradient(90deg, {{ $email_header_background }}, {{ $email_header_background }});
            }

            /* body styles */
            .bodyContainer {}

            .bodyContainer {
                background: url('{{ bm_admin_directory_uri('html/dist/images/email/bg-white.png') }}'), linear-gradient(90deg, #FFFFFF, #FFFFFF);
            }

            .bodyContainer .mcnTextContent p {
                margin: 0 0 12px;
            }

            /* footer styles */            
            .footerContainer{
                background: url('{{ bm_admin_directory_uri('html/dist/images/email/bg-footer.png') }}'), linear-gradient(90deg, #EFEFF1, #EFEFF1);
            }
            @media only screen and (max-width: 480px){
                body,table,td,p,a,li{
                    -webkit-text-size-adjust:none !important;
                }
            }	
            @media only screen and (max-width: 480px){
                body{
                    width:100% !important;
                    min-width:100% !important;
                }
            }	
            @media only screen and (max-width: 480px){
                h1,h2,h3{
                    line-height:150% !important;
                }
            }	
            @media only screen and (max-width: 480px){
                h1{
                    font-size:22px !important;
                }
            }	
            @media only screen and (max-width: 480px){
                h2{
                    font-size:20px !important;
                }
            }	
            @media only screen and (max-width: 480px){
                h3{
                    font-size:18px !important;
                }
            }	
            @media only screen and (max-width: 480px){
                h4{
                    font-size:16px !important;
                }
            }	
            @media only screen and (max-width: 480px){
                .mobileHidden{
                    display:none !important;
                }
            }	

            @media only screen and (max-width: 480px) {
                .mobileDisplay {
                    display: initial !important;
                    display: table !important;
                }
            }

            @media only screen and (max-width: 480px) {
                .mcnImage {
                    height: auto !important;
                    width: 100% !important;
                }
            }

            @media only screen and (max-width: 480px) {
                .noPadding {
                    padding: 0 !important;
                }
            }

            @media only screen and (max-width: 480px) {
                .mcnTextContentContainer {
                    max-width: 100% !important;
                    width: 100% !important;
                }
            }

            @media only screen and (max-width: 480px) {

                .mcnTextContent,
                .mcnTextContent p {
                    font-size: 16px !important;
                    line-height: 150% !important;
                    background-color:#000000;
                    background-image:linear-gradient(90deg, #000000, #000000);
                    background-size:100%;
                    background-repeat:repeat;
                    color:transparent!important;
                    background-clip:text;
                    -webkit-background-clip:text;
                    -webkit-text-fill-color:transparent;
                    -moz-background-clip:text;
                    -moz-text-fill-color:transparent;
                }
            }

            @media only screen and (max-width: 480px) {

                .mcnButtonBlockInner,
                .mcnTextContent {
                    padding-right: 0 !important;
                    padding-left: 0 !important;
                }
            }

            @media only screen and (max-width: 480px) {
                .columnsContainer {
                    display: block !important;
                    max-width: 480px !important;
                    padding-top: 0 !important;
                    padding-bottom: 0 !important;
                    padding-left: 0 !important;
                    padding-right: 0 !important;
                    width: 100% !important;
                }
            }

            @media only screen and (max-width: 480px) {
                .mobileCenter {
                    float: none !important;
                    margin: auto !important;
                }
            }
        </style>
    </head>
    <body leftmargin="0" marginwidth="0" marginheight="0">
        <center>
            <table align="center" border="0" cellpadding="0" cellspacing="0" height="100%" width="100%" id="bodyTable">
                <tr>
                    <td align="center" valign="top" id="bodyCell">
                        <!-- BEGIN TEMPLATE // -->
                        <table border="0" cellpadding="0" cellspacing="0" width="100%" id="templateContainer">
                            <tr>
                                <td align="center" valign="top">
                                    <!-- BEGIN HEADER // -->
                                    <table border="0" cellpadding="0" cellspacing="0" width="100%" id="templateHeader">
                                        <tr>
                                            <td valign="top" class="headerContainer">
                                                <table border="0" cellpadding="0" cellspacing="0" class="mcnImageBlock" align="center">
                                                    <tbody class="mcnImageBlockOuter">
                                                        <tr>
                                                            <td valign="top" class="mcnImageBlockInner" style="padding: 0;">
                                                                <table align="center" border="0" cellpadding="0" cellspacing="0" class="mcnImageContentContainer">
                                                                    <tr>
                                                                        <td class="mcnImageContent" valign="top" style="padding: 14px 0 6px;">
                                                                            <a href="{{ $email_logo_link }}" title="{{ $email_logo_title }}" target="_blank">
                                                                                <img src="{{ $email_logo }}" width="{{ $email_logo_width }}" alt="{{ $email_logo_title }}">
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </table>
                                    <!-- // END HEADER -->
                                </td>
                            </tr>
                            <tr>
                                <td align="center" valign="top">
                                    <!-- BEGIN BODY // -->
                                    <table border="0" cellpadding="0" cellspacing="0" width="100%" id="templateBody">
                                        <tr>
                                            <td valign="top" class="bodyContainer">
                                                <table border="0" cellpadding="0" cellspacing="0" align="center" width="100%" class="mcnTextBlock">
                                                    <tbody class="mcnTextBlockOuter">
                                                        <tr>
                                                            <td valign="top" class="mcnTextBlockInner" style="padding: 30px 10px;">
                                                                <table border="0" cellpadding="0" cellspacing="0" align="center" width="100%" class="mcnTextContentContainer" style="max-width: 564px; margin: auto;">
                                                                    <tr>
                                                                        <td align="left" valign="top" class="mcnTextContent dm-text" style="padding: 0;">
                                                                            {!! $body !!}
                                                                        </td>
                                                                    </tr>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </table>
                                    <!-- // END BODY -->
                                </td>
                            </tr>
                            <tr>
                                <td align="center" valign="top">
                                    <!-- BEGIN FOOTER // -->
                                    <table border="0" cellpadding="0" cellspacing="0" width="100%" id="templateFooter">
                                        <tr>
                                            <td valign="top" class="footerContainer">
                                                <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" class="mcnTextBlock">
                                                    <tbody class="mcnTextBlockOuter">
                                                        <tr>
                                                            <td valign="top" class="mcnTextBlockInner" style="padding: 28px 10px;">
                                                                <table align="center" border="0" cellpadding="0" cellspacing="0" width="100%" class="mcnTextContentContainer" style="max-width: 564px; margin: auto;">
                                                                    <tbody>
                                                                        <tr>
                                                                            <td align="center" valign="top" class="mcnTextContent" style="padding: 0;">
                                                                                <p class="dm-text" style="margin: 0 0 2px; font-size: 14px; line-height: 24px;">
                                                                                    © {{ date('Y') }}
                                                                                    <strong>{{ $web_name }}</strong>.
                                                                                    Mọi quyền được bảo lưu.
                                                                                </p>
                                                                            </td>
                                                                        </tr>
                                                                    </tbody>
                                                                </table>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    </table>
                                    <!-- // END FOOTER -->
                                </td>
                            </tr>
                        </table>
                        <!-- // END TEMPLATE -->
                    </td>
                </tr>
            </table>
        </center>
    </body>
</html>