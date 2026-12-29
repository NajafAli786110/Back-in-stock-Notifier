document.addEventListener('click', async (event) => {
    const submitBtn = event.target.closest('.notify-submit-btn');
    if (!submitBtn) return;

    submitBtn.setAttribute('disabled', true);
    const customFormWrapper = submitBtn.closest('.bisn_custom-notify-wrapper');
    if (!customFormWrapper) return;

    const notice = customFormWrapper.querySelector(".bisn-notice-message");
    const email = customFormWrapper.querySelector('.subscriber_email');
    const botDetection = customFormWrapper.querySelector(".website_url").value.trim();
    const subs_email = email.value.trim();

    // Check Email
    if (false === email.checkValidity()) {
        notice.textContent = "Please enter a valid email address";
        notice.classList.remove('success');
        notice.classList.add('error');
        submitBtn.removeAttribute('disabled');
        return;
    }

    const id = customFormWrapper.dataset.productId;


    if (!subs_email || !id || !Number.isInteger(Number(id)) || Number(id) < 1) {
        notice.textContent = "Please fill up the details completely";
        notice.classList.remove('success');
        notice.classList.add('error');
        submitBtn.removeAttribute('disabled');
        return;
    }

    const response = await fetchData(subs_email, id, botDetection);
    if (response) {
        notice.textContent = response['message'];
        submitBtn.removeAttribute('disabled');

        // Change color for message.
        if (response.status === 'fail') {
            notice.classList.remove('success');
            notice.classList.add('error');
        } else {
            notice.classList.remove('error');
            notice.classList.add('success');
        }
    }

    return;
});

// The input sits inside WooCommerce's cart form, so Enter would press "Add to cart" instead of our button.
document.addEventListener("keydown", function (event) {
    if (event.key !== 'Enter') {
        return;
    }

    const input = event.target.closest('.bisn_custom-notify-wrapper input');
    if (!input) return;

    event.preventDefault();
    input.closest('.bisn_custom-notify-wrapper').querySelector('.notify-submit-btn').click();
})

const fetchData = async (email, id, botDetect) => {
    try {
        const response = await fetch(bisnData.restUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                ...(bisnData.nonce && { 'X-WP-Nonce': bisnData.nonce })
            },
            body: JSON.stringify({
                product_id: Number(id),
                email: email,
                bot_detect: botDetect
            })
        });

        const data = await response.json();

        return {
            status: response.ok ? 'success' : 'fail',
            code: response.status,
            message: data.message || 'Something went wrong.'
        };

    } catch (error) {
        console.log(error);
        return {
            status: 'fail',
            code: 0,
            message: "Something went wrong. Please try again."
        };
    }
};