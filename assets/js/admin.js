// Shared dashboard behaviors
// - Auto-collapse the admin or patient sidebar after clicking a menu item

(function(){
  document.addEventListener('DOMContentLoaded', function(){
    if (typeof bootstrap === 'undefined' || !bootstrap.Collapse) return;

    function wireSidebar(sidebarId){
      var el = document.getElementById(sidebarId);
      if (!el) return;
      var collapse = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
      el.querySelectorAll('a.list-group-item').forEach(function(link){
        link.addEventListener('click', function(){
          collapse.hide();
        });
      });
    }

    wireSidebar('adminSidebar');
    wireSidebar('patientSidebar');
    wireSidebar('doctorSidebar');
  });
})();
