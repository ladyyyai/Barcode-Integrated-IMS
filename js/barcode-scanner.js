/**
 * Hardware Barcode Scanner Support
 * Detects rapid keyboard input from barcode scanners
 */

class BarcodeScanner {
  constructor(callback, options = {}) {
    this.callback = callback;
    this.buffer = '';
    this.timeout = null;
    this.timeWindow = options.timeWindow || 100; // ms between keystrokes
    this.minLength = options.minLength || 3;
    this.enabled = true;
    this.activeElement = null;
    
    this.handleKeyPress = this.handleKeyPress.bind(this);
    this.init();
  }
  
  init() {
    document.addEventListener('keypress', this.handleKeyPress);
  }
  
  handleKeyPress(e) {
    if (!this.enabled) return;
    
    // Ignore if user is typing in an input field (unless it's the barcode input field)
    const target = e.target;
    if (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA') {
      // Check if it's a barcode input field
      if (!target.id.includes('barcode') && !target.dataset.barcodeInput) {
        return;
      }
    }
    
    // Clear existing timeout
    if (this.timeout) {
      clearTimeout(this.timeout);
    }
    
    // Add character to buffer
    if (e.key === 'Enter') {
      // Scanner finished - process the barcode
      if (this.buffer.length >= this.minLength) {
        this.callback(this.buffer.trim());
      }
      this.buffer = '';
    } else {
      this.buffer += e.key;
      
      // Set timeout to clear buffer if input stops
      this.timeout = setTimeout(() => {
        this.buffer = '';
      }, this.timeWindow);
    }
  }
  
  enable() {
    this.enabled = true;
  }
  
  disable() {
    this.enabled = false;
    this.buffer = '';
  }
  
  destroy() {
    document.removeEventListener('keypress', this.handleKeyPress);
    if (this.timeout) {
      clearTimeout(this.timeout);
    }
  }
}

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
  module.exports = BarcodeScanner;
}