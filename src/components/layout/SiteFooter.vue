<template>
  <footer>
    <RouterLink class="wordmark" :to="{ name: 'home' }">Giusti Riccardo</RouterLink>
    <span>© {{ new Date().getFullYear() }}</span>
    <nav aria-label="Informazioni legali">
      <RouterLink :to="{ name: 'privacy' }">Privacy e cookie</RouterLink>
      <RouterLink :to="{ name: 'legal' }">Note legali</RouterLink>
    </nav>
    <div class="footer-actions">
      <div class="footer-socials">
        <a
          class="footer-social footer-social--facebook"
          href="https://www.facebook.com/people/Rick-Right/100084190362098/"
          target="_blank"
          rel="noopener noreferrer"
          aria-label="Facebook"
        >
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path
              d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073c0 6.025 4.388 11.02 10.125 11.927v-8.437H7.078v-3.49h3.047v-2.66c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.49 0-1.956.931-1.956 1.887v2.264h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.099 24 12.073Z"
            />
          </svg>
        </a>
        <a
          class="footer-social footer-social--instagram"
          href="https://www.instagram.com/23maggio1962"
          target="_blank"
          rel="noopener noreferrer"
          aria-label="Instagram"
        >
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="5" />
            <circle cx="12" cy="12" r="4" />
            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
          </svg>
        </a>
      </div>
    </div>
  </footer>
</template>

<style scoped>
footer {
  width: 100%;
  min-height: 128px;
  margin-inline: auto;
  padding-inline: var(--page-gutter);
  border-top: 1px solid var(--line);
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 24px;
  color: var(--muted);
  font: 13px/1.5 var(--ui);
}
footer nav {
  display: flex;
  flex-wrap: wrap;
  gap: 0 24px;
}
footer .wordmark {
  font-family: Georgia, serif;
  font-size: 24px;
  color: var(--ink);
}
footer a {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
}
.footer-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 16px 24px;
}
.footer-socials {
  display: flex;
  align-items: center;
  gap: 8px;
}
.footer-social {
  position: relative;
  isolation: isolate;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  color: var(--ink);
  transition: color 0.2s ease;
}
.footer-social::before {
  content: '';
  position: absolute;
  inset: 0;
  z-index: -1;
  border-radius: inherit;
  background: var(--social-background);
  opacity: 0;
  transform: scale(0.65);
  transition:
    opacity 0.2s ease,
    transform 0.2s ease;
}
.footer-social--facebook {
  --social-background: #1877f2;
}
.footer-social--instagram {
  --social-background: radial-gradient(circle at 30% 105%, #fdf497 0%, #fd5949 40%, #d6249f 65%, #285aeb 100%);
}
.footer-social svg {
  width: 20px;
  height: 20px;
}
.footer-social:focus-visible {
  color: #fff;
}
.footer-social:focus-visible::before {
  opacity: 1;
  transform: scale(1);
}
@media (hover: hover) {
  .footer-social:hover {
    color: #fff;
  }
  .footer-social:hover::before {
    opacity: 1;
    transform: scale(1);
  }
}

@media (max-width: 760px) {
  footer {
    flex-wrap: wrap;
    gap: 8px 24px;
    padding-block: 24px;
  }
  footer .wordmark {
    width: 100%;
  }
  footer nav {
    width: 100%;
    order: 1;
  }
  .footer-actions {
    margin-left: auto;
    gap: 8px 16px;
  }
}
</style>
