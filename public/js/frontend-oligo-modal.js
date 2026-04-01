// Initialize OligoTableManager for frontend order detail modals
console.log('🚀 Frontend oligo modal script loaded');

document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 DOM Content Loaded');
    
    // Wait for OligoTableManager to be available
    function waitForOligoTableManager() {
        console.log('🔍 Checking for OligoTableManager...', typeof OligoTableManager);
        
        if (typeof OligoTableManager !== 'undefined') {
            console.log('✅ OligoTableManager loaded successfully');
            initializeModals();
        } else {
            console.log('⏳ Waiting for OligoTableManager...');
            setTimeout(waitForOligoTableManager, 100);
        }
    }
    
    function initializeModals() {
        // Find all oligo modals
        const modals = document.querySelectorAll('[id^="oligoModal"]');
        console.log('🔍 Found', modals.length, 'oligo modals');
        
        modals.forEach(function(modal) {
            console.log('🔧 Setting up modal:', modal.id);
            
            modal.addEventListener('shown.bs.modal', function() {
                const modalId = this.id;
                const key = modalId.replace('oligoModal', '');
                
                console.log('🔍 Modal', key, 'opened, initializing OligoTableManager...');
                
                try {
                    const oligoTableManager = new OligoTableManager();
                    const sequences = JSON.parse(this.getAttribute('data-sequences'));
                    const productType = this.getAttribute('data-product-type');
                    
                    console.log('📊 Sequences data:', sequences);
                    console.log('🎯 Product type:', productType);
                    console.log('📋 Sequences count:', sequences ? sequences.length : 0);
                    
                    oligoTableManager.createTableHeader(productType, 'oligoTableHeader' + key);
                    oligoTableManager.updateOligoTable(sequences, 'oligoTableBody' + key, productType);
                    
                    console.log('✅ Table created successfully for modal', key);
                    
                } catch (error) {
                    console.error('❌ Error creating table for modal', key, ':', error);
                }
            });
        });
    }
    
    // Start waiting for OligoTableManager
    waitForOligoTableManager();
});
