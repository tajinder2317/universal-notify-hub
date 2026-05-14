/**
 * Universal Notify Hub JavaScript SDK
 * 
 * @package Universal_Notify_Hub
 */

(function(window) {
    'use strict';

    var UNH = {
        config: {
            apiUrl: '',
            nonce: '',
            debug: false
        },

        /**
         * Initialize SDK
         */
        init: function(config) {
            this.config = Object.assign(this.config, config);
            this.log('SDK initialized');
        },

        /**
         * Register device token
         */
        registerToken: function(token, platform, provider, deviceInfo) {
            var self = this;
            
            var data = {
                token: token,
                platform: platform || 'web',
                provider: provider || 'fcm'
            };

            if (deviceInfo) {
                data.device_name = deviceInfo.deviceName;
                data.device_id = deviceInfo.deviceId;
                data.app_version = deviceInfo.appVersion;
                data.os_version = deviceInfo.osVersion;
            }

            return fetch(this.config.apiUrl + '/register-token', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': this.config.nonce
                },
                body: JSON.stringify(data)
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                self.log('Token registered:', data);
                return data;
            })
            .catch(function(error) {
                self.log('Error registering token:', error);
                throw error;
            });
        },

        /**
         * Remove device token
         */
        removeToken: function(tokenId) {
            var self = this;
            
            return fetch(this.config.apiUrl + '/remove-token', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': this.config.nonce
                },
                body: JSON.stringify({
                    token_id: tokenId
                })
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                self.log('Token removed:', data);
                return data;
            })
            .catch(function(error) {
                self.log('Error removing token:', error);
                throw error;
            });
        },

        /**
         * Get user tokens
         */
        getTokens: function() {
            var self = this;
            
            return fetch(this.config.apiUrl + '/tokens', {
                method: 'GET',
                headers: {
                    'X-WP-Nonce': this.config.nonce
                }
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                self.log('Tokens retrieved:', data);
                return data;
            })
            .catch(function(error) {
                self.log('Error getting tokens:', error);
                throw error;
            });
        },

        /**
         * Get user notifications
         */
        getNotifications: function(page, perPage) {
            var self = this;
            var url = this.config.apiUrl + '/user-notifications';
            
            if (page) {
                url += '?page=' + page;
            }
            if (perPage) {
                url += (page ? '&' : '?') + 'per_page=' + perPage;
            }
            
            return fetch(url, {
                method: 'GET',
                headers: {
                    'X-WP-Nonce': this.config.nonce
                }
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {
                self.log('Notifications retrieved:', data);
                return data;
            })
            .catch(function(error) {
                self.log('Error getting notifications:', error);
                throw error;
            });
        },

        /**
         * Log message
         */
        log: function() {
            if (this.config.debug && console && console.log) {
                console.log.apply(console, ['[UNH SDK]'].concat(Array.prototype.slice.call(arguments)));
            }
        }
    };

    // Export to window
    window.UNH = UNH;

})(window);
