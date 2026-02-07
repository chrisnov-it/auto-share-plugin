document.addEventListener('DOMContentLoaded', function() {
    const publishButton = document.getElementById('publish');
    
    if (publishButton) {
        publishButton.addEventListener('click', function() {
            setTimeout(function() {
                const postId = document.getElementById('post_ID').value;
                const postTitle = document.getElementById('title').value;
                const postUrl = document.getElementById('guid').value;

                // AJAX request to share the post
                fetch(ajaxurl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': wpApiSettings.nonce
                    },
                    body: JSON.stringify({
                        action: 'auto_share_post',
                        post_id: postId,
                        title: postTitle,
                        url: postUrl
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Post shared successfully:', data);
                    } else {
                        console.error('Error sharing post:', data);
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                });
            }, 1000); // Delay to ensure the post is published before sharing
        });
    }
});