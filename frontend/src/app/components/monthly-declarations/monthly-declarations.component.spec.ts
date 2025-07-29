import { ComponentFixture, TestBed } from '@angular/core/testing';

import { MonthlyDeclarationsComponent } from './monthly-declarations.component';

describe('MonthlyDeclarationsComponent', () => {
  let component: MonthlyDeclarationsComponent;
  let fixture: ComponentFixture<MonthlyDeclarationsComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [MonthlyDeclarationsComponent]
    })
    .compileComponents();
    
    fixture = TestBed.createComponent(MonthlyDeclarationsComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
