// Mobile Menu Toggle
const hamburger = document.getElementById('hamburger');
const navMenu = document.getElementById('navMenu');

if (hamburger && navMenu) {
    hamburger.addEventListener('click', () => {
        navMenu.classList.toggle('active');
        hamburger.classList.toggle('active');
    });

    // Close menu when clicking on a link
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            navMenu.classList.remove('active');
            hamburger.classList.remove('active');
        });
    });
}

// Smooth Scrolling
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            const headerOffset = 80;
            const elementPosition = target.getBoundingClientRect().top;
            const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

            window.scrollTo({
                top: offsetPosition,
                behavior: 'smooth'
            });
        }
    });
});

// Header Scroll Effect
let lastScroll = 0;
const header = document.querySelector('.header');

window.addEventListener('scroll', () => {
    const currentScroll = window.pageYOffset;
    
    if (currentScroll > 100) {
        header.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.15)';
    } else {
        header.style.boxShadow = '0 2px 10px rgba(0, 0, 0, 0.1)';
    }
    
    lastScroll = currentScroll;
});

// Form Submission with Email
const contactForm = document.querySelector('.contact-form');
const submitBtn = document.getElementById('submitBtn');
const formMessage = document.getElementById('formMessage');

if (contactForm) {
    contactForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        // Get form data
        const formData = new FormData(contactForm);
        const name = contactForm.querySelector('#name').value;
        const phone = contactForm.querySelector('#phone').value;
        const email = contactForm.querySelector('#email').value;
        const service = contactForm.querySelector('#service').value;
        const message = contactForm.querySelector('#message').value;
        
        // Validation
        if (!name || !phone || !email || !service) {
            showMessage('Please fill in all required fields.', 'error');
            return;
        }
        
        // Disable submit button and show loading
        submitBtn.disabled = true;
        submitBtn.textContent = 'Booking...';
        formMessage.style.display = 'none';
        
        try {
            // Send form data to PHP script
            const response = await fetch('api/send-appointment.php', {
                method: 'POST',
                body: formData
            });
            
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            
            const result = await response.json();
            
            console.log('Server response:', result); // Debug log
            
            if (result.success) {
                showMessage(result.message, 'success');
                contactForm.reset();
                
                // Log if email wasn't sent but appointment was saved
                if (result.email_sent === false) {
                    console.warn('Email not sent, but appointment was logged');
                }
                
                // Auto-open WhatsApp link if available
                if (result.whatsapp_link) {
                    if (result.whatsapp_sent) {
                        // Message was sent automatically via API
                        console.log('WhatsApp message sent automatically');
                    } else {
                        // Auto-open WhatsApp with pre-filled message
                        window.open(result.whatsapp_link, '_blank');
                    }
                    // Also show button as backup
                    showWhatsAppButton(result.whatsapp_link);
                }
            } else {
                showMessage(result.error || 'Something went wrong. Please try again.', 'error');
            }
        } catch (error) {
            console.error('Error submitting form:', error);
            showMessage('Failed to send appointment request. Please try again or contact us directly at the phone number above.', 'error');
        } finally {
            // Re-enable submit button
            submitBtn.disabled = false;
            submitBtn.textContent = 'Book Appointment';
        }
    });
}

// Function to show form messages
function showMessage(message, type) {
    formMessage.textContent = message;
    formMessage.style.display = 'block';
    formMessage.className = type; // Add success or error class
    
    // Scroll to message
    formMessage.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    
    // Auto-hide success message after 5 seconds
    if (type === 'success') {
        setTimeout(() => {
            formMessage.style.display = 'none';
        }, 5000);
    }
}

// Function to show WhatsApp button
function showWhatsAppButton(whatsappLink) {
    // Remove existing WhatsApp button if any
    const existingBtn = document.getElementById('whatsappBtn');
    if (existingBtn) {
        existingBtn.remove();
    }
    
    // Create WhatsApp button
    const whatsappBtn = document.createElement('a');
    whatsappBtn.id = 'whatsappBtn';
    whatsappBtn.href = whatsappLink;
    whatsappBtn.target = '_blank';
    whatsappBtn.className = 'btn btn-primary';
    whatsappBtn.style.cssText = 'margin-top: 1rem; display: inline-flex; align-items: center; gap: 0.5rem; background: #25D366; color: white;';
    whatsappBtn.innerHTML = '📱 Open WhatsApp Notification';
    
    // Insert after form message
    formMessage.parentNode.insertBefore(whatsappBtn, formMessage.nextSibling);
}

// Intersection Observer for Animation on Scroll
const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, observerOptions);

// Observe service cards and other elements
document.addEventListener('DOMContentLoaded', () => {
    const serviceCards = document.querySelectorAll('.service-card');
    const features = document.querySelectorAll('.feature');
    
    serviceCards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(30px)';
        card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(card);
    });
    
    features.forEach(feature => {
        feature.style.opacity = '0';
        feature.style.transform = 'translateY(30px)';
        feature.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(feature);
    });
});
