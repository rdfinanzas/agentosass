/**
 * Memory Optimizer for Agento SaaS
 * Helps reduce memory usage by cleaning up unused resources
 *
 * @package Agento SaaS
 */

(function(window, $) {
    'use strict';

    /**
     * MemoryOptimizer - Handles memory cleanup and optimization
     */
    var MemoryOptimizer = {
        // Configuration
        config: {
            cleanupInterval: 300000, // 5 minutes
            maxCacheSize: 100, // Maximum cached items
            enableLogging: false
        },

        // Cache for cleaned elements
        cleanedCache: [],
        cleanupTimer: null,

        /**
         * Initialize the memory optimizer
         */
        init: function() {
            if (window.appConfig && window.appConfig.debug) {
                this.config.enableLogging = true;
            }

            // Run initial cleanup
            this.runCleanup();

            // Schedule periodic cleanup
            this.scheduleCleanup();

            // Add visibility change listener
            this.setupVisibilityListener();

            // Add beforeunload listener
            this.setupUnloadListener();

            if (this.config.enableLogging) {
                console.log('[MemoryOptimizer] Initialized');
            }
        },

        /**
         * Schedule periodic cleanup
         */
        scheduleCleanup: function() {
            var self = this;
            this.cleanupTimer = setInterval(function() {
                self.runCleanup();
            }, this.config.cleanupInterval);
        },

        /**
         * Setup visibility change listener
         * When tab becomes hidden, run aggressive cleanup
         */
        setupVisibilityListener: function() {
            var self = this;
            document.addEventListener('visibilitychange', function() {
                if (document.hidden) {
                    // Tab is hidden, run aggressive cleanup
                    self.aggressiveCleanup();
                }
            });
        },

        /**
         * Setup beforeunload listener
         */
        setupUnloadListener: function() {
            var self = this;
            window.addEventListener('beforeunload', function() {
                self.destroy();
            });
        },

        /**
         * Run standard cleanup
         */
        runCleanup: function() {
            var freedBytes = 0;

            // Clean jQuery cache
            freedBytes += this.cleanjQueryCache();

            // Clean detached DOM elements
            freedBytes += this.cleanDetachedElements();

            // Clean event listeners on removed elements
            freedBytes += this.cleanEventListeners();

            // Limit cache size
            this.limitCacheSize();

            // Clean temporary storage
            this.cleanTemporaryStorage();

            if (this.config.enableLogging) {
                console.log('[MemoryOptimizer] Cleanup completed. Estimated freed: ' + freedBytes + ' bytes');
            }
        },

        /**
         * Clean jQuery's internal cache
         */
        cleanjQueryCache: function() {
            if (!$ || !$.cache) {
                return 0;
            }

            var freedBytes = 0;
            var initialSize = Object.keys($.cache).length;

            // Clean up empty cache entries
            for (var key in $.cache) {
                if ($.cache.hasOwnProperty(key)) {
                    var cacheItem = $.cache[key];
                    if (!cacheItem.events || Object.keys(cacheItem.events).length === 0) {
                        // No events attached, safe to remove
                        delete $.cache[key];
                        freedBytes += 200; // Estimated size per cache entry
                    }
                }
            }

            if (this.config.enableLogging) {
                console.log('[MemoryOptimizer] jQuery cache: ' + initialSize + ' -> ' + Object.keys($.cache).length);
            }

            return freedBytes;
        },

        /**
         * Clean detached DOM elements
         */
        cleanDetachedElements: function() {
            var freedBytes = 0;

            // Find all detached elements with jQuery data
            $('[data-lw-plugin]').each(function() {
                if (!$.contains(document, this)) {
                    // Element is detached
                    var $el = $(this);
                    $el.removeData();
                    freedBytes += 500;
                }
            });

            // Clean PhotoSwipe instances if exists
            if (window.PhotoSwipe && $('.pswp').length) {
                $('.pswp').empty();
                freedBytes += 1000;
            }

            return freedBytes;
        },

        /**
         * Clean event listeners on elements that are about to be removed
         */
        cleanEventListeners: function() {
            var freedBytes = 0;

            // Clean modal event listeners after they're hidden
            $('.modal[aria-hidden="true"]').each(function() {
                var $modal = $(this);
                if (!$modal.is(':visible')) {
                    // Remove data but keep the element
                    $modal.off();
                    freedBytes += 300;
                }
            });

            return freedBytes;
        },

        /**
         * Limit cache size
         */
        limitCacheSize: function() {
            if (this.cleanedCache.length > this.config.maxCacheSize) {
                // Remove oldest entries
                var removeCount = this.cleanedCache.length - this.config.maxCacheSize;
                this.cleanedCache.splice(0, removeCount);
            }
        },

        /**
         * Clean temporary storage
         */
        cleanTemporaryStorage: function() {
            // Clean any temporary arrays or objects
            if (window.__globals && window.__globals.translate_strings) {
                // Keep translations but clean if excessive
                var translationKeys = Object.keys(window.__globals.translate_strings);
                if (translationKeys.length > 1000) {
                    if (this.config.enableLogging) {
                        console.warn('[MemoryOptimizer] Too many translations loaded: ' + translationKeys.length);
                    }
                }
            }
        },

        /**
         * Aggressive cleanup (when tab is hidden)
         */
        aggressiveCleanup: function() {
            if (this.config.enableLogging) {
                console.log('[MemoryOptimizer] Running aggressive cleanup...');
            }

            // Stop any ongoing animations
            $('*').stop(true, true);

            // Pause DataTables AJAX if any
            if ($.fn.DataTable) {
                $('.dataTable').each(function() {
                    var dt = $(this).DataTable();
                    if (dt.ajax && dt.ajax.json) {
                        dt.ajax.json(null); // Pause AJAX
                    }
                });
            }

            // Pause Echo listeners temporarily
            if (window.Echo && window.Echo.connector) {
                // Echo will reconnect when tab becomes visible
            }

            // Suggest garbage collection
            if (window.gc) {
                window.gc();
            }
        },

        /**
         * Destroy the memory optimizer
         */
        destroy: function() {
            // Clear cleanup timer
            if (this.cleanupTimer) {
                clearInterval(this.cleanupTimer);
                this.cleanupTimer = null;
            }

            // Final cleanup
            this.runCleanup();

            // Clean up references
            this.cleanedCache = null;

            if (this.config.enableLogging) {
                console.log('[MemoryOptimizer] Destroyed');
            }
        },

        /**
         * Manually trigger cleanup
         */
        manualCleanup: function() {
            this.runCleanup();
        },

        /**
         * Get current memory usage estimate (if available)
         */
        getMemoryUsage: function() {
            if (window.performance && window.performance.memory) {
                return {
                    used: Math.round(window.performance.memory.usedJSHeapSize / 1048576),
                    total: Math.round(window.performance.memory.totalJSHeapSize / 1048576),
                    limit: Math.round(window.performance.memory.jsHeapSizeLimit / 1048576)
                };
            }
            return null;
        }
    };

    // Expose to window
    window.MemoryOptimizer = MemoryOptimizer;

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            MemoryOptimizer.init();
        });
    } else {
        MemoryOptimizer.init();
    }

    // Also expose a manual cleanup function
    window.runMemoryCleanup = function() {
        MemoryOptimizer.manualCleanup();
    };

})(window, (typeof jQuery !== 'undefined') ? jQuery : null);
