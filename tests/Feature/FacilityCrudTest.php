<?php
namespace Tests\Feature;

use App\Models\{Facility,Service,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_edit_and_delete_unused_facility_but_not_assigned_facility(): void
    {
        $manager=User::create(['name'=>'QA Manager','email'=>'facility-manager@example.test','password'=>'QA-password-123','role'=>'admin','phone'=>'081234567890']);
        config(['pawcare_access.staff_manager_ids'=>[(string)$manager->id]]);
        $this->actingAs($manager);
        $unused=Facility::create(['name'=>'Unused QA','is_active'=>true]);
        $this->get(route('admin.facilities.index'))->assertOk()->assertSee('Hapus Unused QA');
        $this->get(route('admin.facilities.edit',$unused))->assertOk();
        $this->patch(route('admin.facilities.update',$unused),['name'=>'Renamed QA','is_active'=>1])->assertRedirect(route('admin.facilities.index'))->assertSessionHasNoErrors();
        $this->delete(route('admin.facilities.destroy',$unused))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('facilities',['id'=>$unused->id]);
        $this->assertDatabaseHas('business_audit_events',['action'=>'facility.deleted','subject'=>'facility:'.$unused->id]);
        $used=Facility::create(['name'=>'Assigned QA','is_active'=>true]);
        $service=Service::create(['name'=>'Hotel QA','type'=>'pet_hotel','price'=>100000,'capacity'=>5,'is_active'=>true]);
        $service->facilities()->attach($used->id);
        $this->delete(route('admin.facilities.destroy',$used))->assertSessionHasErrors('facility');
        $this->assertDatabaseHas('facility_service',['facility_id'=>$used->id,'service_id'=>$service->id]);
        $this->patch(route('admin.facilities.deactivate',$used))->assertRedirect();
        $this->assertFalse($used->fresh()->is_active);
        $this->assertDatabaseHas('facility_service',['facility_id'=>$used->id,'service_id'=>$service->id]);
    }

    public function test_non_manager_cannot_delete_or_deactivate(): void
    {
        $staff=User::create(['name'=>'QA Staff','email'=>'facility-staff@example.test','password'=>'QA-password-123','role'=>'admin','phone'=>'081234567890']);
        config(['pawcare_access.staff_manager_ids'=>['999999']]);
        $facility=Facility::create(['name'=>'Protected QA']);
        $this->actingAs($staff)->delete(route('admin.facilities.destroy',$facility))->assertForbidden();
        $this->patch(route('admin.facilities.deactivate',$facility))->assertForbidden();
        $this->get(route('admin.facilities.edit',$facility))->assertForbidden();
        $this->assertDatabaseHas('facilities',['id'=>$facility->id]);
    }
}
