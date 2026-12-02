(function () {
    'use strict';
    var stopActive = null;
    window.mkaScrollInstallationRequests = function () {
        if (stopActive) stopActive();
        var target = document.getElementById('solicitacoes-instalacao');
        if (!target) return;
        var stopped = false, timer, deadline = Date.now() + 6000;
        var keys = ['ArrowUp','ArrowDown','PageUp','PageDown','Home','End',' '];
        function cancel(event) {
            if (event && event.type === 'keydown' && keys.indexOf(event.key) < 0) return;
            stopped = true; clearTimeout(timer);
            ['wheel','touchstart','pointerdown','keydown'].forEach(function (type) { window.removeEventListener(type,cancel,true); });
            if (stopActive === cancel) stopActive = null;
        }
        stopActive = cancel;
        ['wheel','touchstart','pointerdown','keydown'].forEach(function (type) { window.addEventListener(type,cancel,{capture:true,passive:true}); });
        function align() {
            if (stopped || !target.isConnected || Date.now() > deadline) { cancel(); return; }
            var nav = document.getElementById('mkauth-dashboard-navbar');
            var offset = nav ? Math.max(0,nav.getBoundingClientRect().bottom) + 12 : 64;
            var top = Math.max(0,target.getBoundingClientRect().top + window.scrollY - offset);
            var limit = Math.max(0,document.documentElement.scrollHeight-window.innerHeight);
            top = Math.min(top,limit);
            if (Math.abs(window.scrollY-top)>2) window.scrollTo({top:top,behavior:'instant'});
            timer = window.setTimeout(align,100);
        }
        align();
    };
})();
