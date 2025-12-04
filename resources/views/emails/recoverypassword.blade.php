<!doctype html>
<html lang="en-US">

<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <title>Reset password</title>
    <style type="text/css">
        a:hover {text-decoration: underline !important;}
    </style>
</head>

<body marginheight="0" topmargin="0" marginwidth="0" style="margin: 0px; background-color: #f2f3f8;" leftmargin="0">
    <!--100% body table-->
    <table cellspacing="0" bord er="0" cellpadding="0" width="100%" bgcolor="#f2f3f8"
        style="@import url(https://fonts.googleapis.com/css?family=Rubik:300,400,500,700|Open+Sans:300,400,600,700); font-family: 'Open Sans', sans-serif;">
        <tr>
            <td>
                <table style="background-color: #f2f3f8; max-width:670px;  margin:0 auto;" width="100%" border="0"
                    align="center" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="height:80px;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="text-align:center;">
                          <a href="https://onlyone.ind.br" title="logo" target="_blank">
                            <img width="100" height="100" src="{{$extraContent['image_email_header']}}" title="logo" alt="logo">
                          </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="height:20px;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td>
                            <table width="95%" border="0" align="center" cellpadding="0" cellspacing="0"
                                style="max-width:670px;background:#fff; border-radius:3px; text-align:center;-webkit-box-shadow:0 6px 18px 0 rgba(0,0,0,.06);-moz-box-shadow:0 6px 18px 0 rgba(0,0,0,.06);box-shadow:0 6px 18px 0 rgba(0,0,0,.06);">
                                <tr>
                                    <td style="height:40px;">&nbsp;</td>
                                </tr>
                                <tr>
                                    <td style="padding:0 35px;">
                                        <h1 style="color:#1e1e2d; font-weight:500; margin:0;font-size:32px;font-family:'Rubik',sans-serif;">
                                            Recuperação de senha
                                        </h1>

                                        <h3 style="color:#1e1e2d; font-weight:500; margin:10;font-size:23px;font-family:'Rubik',sans-serif;">
                                            Olá {{ $user->name }}
                                        </h3>

                                        <span
                                            style="display:inline-block; vertical-align:middle; margin:15px 0 26px; border-bottom:1px solid #cecece; width:100px;">
                                        </span>
                                        
                                        <p style="color:#455056; font-size:15px;line-height:24px; margin:0;">
                                            Utilize o código abaixo para alterar sua senha. 
                                        </p>

                                        <p
                                            style="background: <?php echo $extraContent['color']; ?>;text-decoration:none !important; font-weight:500; margin-top:35px; color:#fff;text-transform:uppercase; font-size:14px;padding:10px 24px;display:inline-block;border-radius:50px;">
                                            {{ $extraContent['code'] }}
                                        </p>


                                        <p style="color:#455056; font-size:15px;line-height:24px; margin:10;">
                                            Caso não tenha feito esta solicitação, basta ignorar e excluir esta mensagem.
                                        </p>

                                        <p style="color:#455056; font-size:12px;line-height:24px; margin:0;">
                                            Este e-mail foi gerado automaticamente, por favor não responder. <br />
                                            Em caso de dúvidas entrar em contato pelo e-mail: {{ $extraContent['support'] }}
                                        </p>      
                                    </td>
                                </tr>
                                <tr>
                                    <td style="height:40px;">&nbsp;</td>
                                </tr>
                            </table>
                        </td>
                    <tr>
                        <td style="height:20px;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td style="text-align:center;">
                            <p style="font-size:14px; color:rgba(69, 80, 86, 0.7411764705882353); line-height:18px; margin:0 0 0;">
                                &copy; <strong> {{ $extraContent['contact'] }}</strong>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="height:80px;">&nbsp;</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <!--/100% body table-->
</body>

</html>