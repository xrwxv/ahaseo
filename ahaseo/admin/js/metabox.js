/* AHASEO Metabox Scripts */
(function($) {
    'use strict';

    $(document).ready(function() {
        // Tab switching
        $('.ahaseo-tab').on('click', function() {
            var tab = $(this).data('tab');
            $('.ahaseo-tab').removeClass('active');
            $(this).addClass('active');
            $('.ahaseo-tab-content').removeClass('active');
            $('.ahaseo-tab-content[data-tab="' + tab + '"]').addClass('active');
        });

        // Character count for title
        var $titleInput = $('#ahaseo_title');
        var $titleCount = $('#title-char-count');

        function updateTitleCount() {
            var len = $titleInput.val().length;
            $titleCount.text(len);
            if (len > 60) {
                $titleCount.parent().addClass('error').removeClass('warning');
            } else if (len > 50) {
                $titleCount.parent().addClass('warning').removeClass('error');
            } else {
                $titleCount.parent().removeClass('warning error');
            }
        }

        $titleInput.on('input', updateTitleCount);
        updateTitleCount();

        // Character count for description
        var $descInput = $('#ahaseo_description');
        var $descCount = $('#desc-char-count');

        function updateDescCount() {
            var len = $descInput.val().length;
            $descCount.text(len);
            if (len > 160) {
                $descCount.parent().addClass('error').removeClass('error');
            } else if (len > 150) {
                $descCount.parent().addClass('warning').removeClass('error');
            } else {
                $descCount.parent().removeClass('warning error');
            }
        }

        $descInput.on('input', updateDescCount);
        updateDescCount();

        // AJAX Content Analysis
        $('#ahaseo-analyze-btn').on('click', function() {
            var $btn = $(this);
            var postId = $('#post_ID').val();

            if (!postId) return;

            $btn.prop('disabled', true).text('Analyzing...');

            $.ajax({
                url: ahaSEO.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ahaseo_analyze',
                    nonce: ahaSEO.nonce,
                    post_id: postId
                },
                success: function(response) {
                    if (response.success) {
                        $('#ahaseo-analysis-results').html(response.data.html);

                        var score = response.data.score;
                        var $circle = $('.ahaseo-score-circle');
                        $circle.removeClass('green orange red');

                        if (score >= 80) {
                            $circle.addClass('green');
                        } else if (score >= 50) {
                            $circle.addClass('orange');
                        } else {
                            $circle.addClass('red');
                        }

                        $('.ahaseo-score-number').text(score);
                    }
                    $btn.prop('disabled', false).text('Re-analyze Content');
                },
                error: function() {
                    $btn.prop('disabled', false).text('Re-analyze Content');
                    alert('Analysis failed. Please try again.');
                }
            });
        });

        // Auto-fill OG title from SEO title
        $('#ahaseo_title').on('blur', function() {
            var $ogTitle = $('#ahaseo_og_title');
            if (!$ogTitle.val()) {
                $ogTitle.val($(this).val());
            }
        });

        // Auto-fill OG description from meta description
        $('#ahaseo_description').on('blur', function() {
            var $ogDesc = $('#ahaseo_og_description');
            if (!$ogDesc.val()) {
                $ogDesc.val($(this).val());
            }
        });
    });
})(jQuery);
