<template>
  <footer>
    <RouterLink class="wordmark" :to="{ name: 'home' }">Giusti Riccardo</RouterLink>
    <span>© {{ new Date().getFullYear() }}</span>
    <div class="footer-actions">
      <div class="footer-socials">
        <!-- Replace these spans with links when the profile URLs are available. -->
        <span class="footer-social footer-social--facebook" role="img" aria-label="Facebook">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073c0 6.025 4.388 11.02 10.125 11.927v-8.437H7.078v-3.49h3.047v-2.66c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.49 0-1.956.931-1.956 1.887v2.264h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.099 24 12.073Z" />
          </svg>
        </span>
        <span class="footer-social footer-social--instagram" role="img" aria-label="Instagram">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="5" />
            <circle cx="12" cy="12" r="4" />
            <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
          </svg>
        </span>
      </div>
    </div>
  </footer>
</template>
