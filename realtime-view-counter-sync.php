<?php
/**
 * Plugin Name: Real-Time View Counter Sync
 * Description: مزامنة فورية لعداد المشاهدات الحالي بدون تغيير مكانه في القالب.
 * Version: 3.0
 * Author: الصفوة التقنية
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// تسجيل المشاهدة في قاعدة البيانات
function rtvs_update_post_views() {
    if (is_single()) {
        global $post;
        $post_id = $post->ID;
        $views = (int) get_post_meta($post_id, 'rtv_post_views', true);
        $views++;
        update_post_meta($post_id, 'rtv_post_views', $views);
    }
}
add_action('wp_head', 'rtvs_update_post_views');

// دالة جلب العدد الحالي
function rtvs_get_post_views($postID){
    $count = get_post_meta($postID, 'rtv_post_views', true);
    if($count == ''){
        delete_post_meta($postID, 'rtv_post_views');
        add_post_meta($postID, 'rtv_post_views', '0');
        return "0";
    }
    return $count;
}

// استبدال العدد الموجود في القالب نفسه أثناء العرض
add_filter('the_content', function($content) {
    if (is_single()) {
        global $post;
        $views = rtvs_get_post_views($post->ID);
        $content = preg_replace('/([0-9]+)(?=\s*مشاهدة)/u', $views, $content);
    }
    return $content;
});

// AJAX لتحديث الرقم تلقائيًا بدون تغيير مكانه
add_action('wp_ajax_nopriv_rtvs_refresh', 'rtvs_refresh');
add_action('wp_ajax_rtvs_refresh', 'rtvs_refresh');
function rtvs_refresh() {
    if (isset($_POST['post_id'])) {
        echo rtvs_get_post_views(intval($_POST['post_id']));
    }
    wp_die();
}

// سكريبت التحديث اللحظي
add_action('wp_footer', function() {
    if (is_single()) : ?>
    <script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function() {
        const postId = "<?php global $post; echo $post->ID; ?>";
        const viewElements = Array.from(document.querySelectorAll('*')).filter(el => el.textContent.includes("مشاهدة"));
        if(viewElements.length === 0) return;
        setInterval(() => {
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=rtvs_refresh&post_id=' + postId
            })
            .then(res => res.text())
            .then(num => {
                viewElements.forEach(el => {
                    if (el.textContent.includes("مشاهدة")) {
                        el.innerHTML = el.innerHTML.replace(/[0-9]+(?=\s*مشاهدة)/, num);
                    }
                });
            });
        }, 10000);
    });
    </script>
    <?php endif;
});
