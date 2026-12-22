(function(){
'use strict';
function enhance(root=document){
 root.querySelectorAll('input[name=closed]').forEach(box=>{
  if(box.dataset.closedBound==='1')return;
  box.dataset.closedBound='1';
  const sync=()=>{
   for(const name of ['start','end','minutes','capacity','price']){
    const field=box.form?.elements.namedItem(name);
    if(field)field.disabled=box.checked;
   }
  };
  box.addEventListener('change',sync);sync();
 });
}
window.queueManageEnhance=enhance;
const actionRegions={
 profile:['organization-identity'],
 logo:['organization-identity'],
 public_profile:['profile-form'],
 social_links:['social-form'],
 scheduling_policy:['scheduling-policy'],
 weekly:['schedule-tables'],
 override:['schedule-tables'],
 delete_weekly:['schedule-tables'],
 break_create:['organization-breaks'],
 break_edit:['organization-breaks'],
 break_delete:['organization-breaks'],
 sms_templates:['sms-templates'],
 reminder_settings:['sms-templates'],
 integrations:['integrations'],
 integration_policy:['integration-policy','integrations'],
 tariff_create:['tariffs','provider-services'],
 service_create:['service-types','provider-services','bookable-resources'],
 service_edit:['service-types','provider-services','bookable-resources'],
 service_enable:['service-types','provider-services','bookable-resources'],
 service_disable:['service-types','provider-services','bookable-resources'],
 specialty_create:['provider-specialties','providers'],
 specialty_edit:['provider-specialties','providers'],
 specialty_enable:['provider-specialties','providers'],
 specialty_disable:['provider-specialties','providers'],
 specialty_assign:['provider-specialties','providers'],
 specialty_unassign:['provider-specialties','providers'],
 provider_create:['providers','provider-specialties','provider-services','bookable-resources','queue-displays'],
 provider_edit:['providers','provider-specialties','provider-services','bookable-resources','queue-displays'],
 provider_enable:['providers','provider-specialties','provider-services','bookable-resources','queue-displays'],
 provider_disable:['providers','provider-specialties','provider-services','bookable-resources','queue-displays'],
 provider_hours:['providers'],
 provider_delete_hours:['providers'],
 provider_opening:['providers'],
 provider_delete_opening:['providers'],
 provider_absence:['providers'],
 provider_delete_absence:['providers'],
 absence_case_contact:['providers'],
 provider_service_save:['provider-services'],
 resource_create:['bookable-resources'],
 resource_edit:['bookable-resources'],
 resource_enable:['bookable-resources'],
 resource_disable:['bookable-resources'],
 resource_service_attach:['bookable-resources'],
 resource_service_detach:['bookable-resources'],
 resource_hours_add:['bookable-resources'],
 resource_hours_delete:['bookable-resources'],
 resource_absence_add:['bookable-resources'],
 resource_absence_delete:['bookable-resources'],
 resource_opening_add:['bookable-resources'],
 resource_opening_delete:['bookable-resources'],
 cross_unit_service_mapping_save:['service-types'],
 cross_unit_service_mapping_remove:['service-types'],
 referral_policy_save:['referral-policy'],
 display_create:['queue-displays'],
 display_edit:['queue-displays'],
 display_revoke:['queue-displays']
};
function boot(){
 enhance();
window.queuePartialActions?.({
 root:'manage-workspace',route:'manage',
 regions:Object.values(actionRegions).flat().filter((value,index,all)=>all.indexOf(value)===index),
 actionRegions,focusRegion:true
});
}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",boot,{once:true});
else boot();
})();
