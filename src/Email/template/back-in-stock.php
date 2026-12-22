<?php
/**
 * Back in stock email template.
 * 
 * @package EngineWP\BackInStockNotifier.
 */

ob_start();
?>

<!DOCTYPE html>
<html>
<body style="margin:0; padding:30px 15px; background-color:#f4f4f4; font-family:Arial,sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; margin:auto; background:#ffffff; border-radius:8px;">
        <tr>
            <td style="padding:35px 30px; text-align:center;">

                <h1 style="color:#222222; font-size:24px;">
                    Good News! 🎉
                </h1>

                <p style="color:#555555; font-size:16px; line-height:1.6;">
                    The product you've been waiting for is finally back in stock!
                </p>

                <h2 style="color:#222222; font-size:20px;">
                    <?php echo esc_html( $product_name ); ?>
                </h2>

                <p style="color:#666666; font-size:14px; line-height:1.6;">
                    Don't miss out. Get yours before it runs out again.
                </p>

                <a href="<?php echo esc_url( $product_url ); ?>"
                   style="display:inline-block; padding:14px 28px; background:#222222; color:#ffffff; text-decoration:none; border-radius:5px; font-weight:bold;">
                    Shop Now
                </a>

                <p style="margin-top:35px; color:#999999; font-size:12px;">
                    You received this email because you subscribed to a back-in-stock notification.
                </p>

                <a href="<?php echo esc_url( $unsubscribe_url ); ?>"
                   style="color:#999999; font-size:12px;">
                    Unsubscribe
                </a>

            </td>
        </tr>
    </table>

</body>
</html>

<?php
return ob_get_clean();