import { ComponentFixture, TestBed } from '@angular/core/testing';

import { OperationsPopupComponent } from './operations-popup.component';

describe('OperationsPopupComponent', () => {
  let component: OperationsPopupComponent;
  let fixture: ComponentFixture<OperationsPopupComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [OperationsPopupComponent]
    })
    .compileComponents();
    
    fixture = TestBed.createComponent(OperationsPopupComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
