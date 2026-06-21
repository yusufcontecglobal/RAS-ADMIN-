import { TaxclearancecertificatedeclinedComponent } from './taxclearancecertificate/taxclearancecertificatedeclined/taxclearancecertificatedeclined.component';
import { TaxclearancecertificateapprovedComponent } from './taxclearancecertificate/taxclearancecertificateapproved/taxclearancecertificateapproved.component';
import { TaxclearancecertificateawaitingapprovalComponent } from './taxclearancecertificate/taxclearancecertificateawaitingapproval/taxclearancecertificateawaitingapproval.component';
import { TaxclearancecertificateapplicationComponent } from './taxclearancecertificate/taxclearancecertificateapplication/taxclearancecertificateapplication.component';
import { StamppaymenthistoryComponent } from "./stampduty/stamppaymenthistory/stamppaymenthistory.component";
import { ForgotpasswordComponent } from "./auth/forgotpassword/forgotpassword.component";
import { UseractivitiesComponent } from "./auth/useractivities/useractivities.component";
import { FaqComponent } from "./website/faq/faq.component";

import { LogoutComponent } from "./auth/logout/logout.component";
import { PagenotfoundComponent } from "./pagenotfound/pagenotfound.component";
import { LoginComponent } from "./auth/login/login.component";
import { DeleteComponent } from "./paye/delete/delete.component";
import { EditComponent } from "./users/edit/edit.component";

import { DashboardComponent } from "./dashboard/dashboard.component";
import { NgModule } from "@angular/core";
import { Routes, RouterModule } from "@angular/router";

import { AdduserComponent } from "./users/adduser/adduser.component";
import { DisplayuserComponent } from "./paye/displayuser/displayuser.component";
import { ChangepasswordComponent } from "./auth/changepassword/changepassword.component";

import { AllcasesComponent } from "./paye/allcases/allcases.component";
import { NotificationComponent } from "./paye/notification/notification.component";
import { VerifyotpComponent } from "./auth/verifyotp/verifyotp.component";
import { ResetpasswordComponent } from "./auth/resetpassword/resetpassword.component";

import { EmployeescheduleComponent } from "./paye/monthlyremittance/employeeschedule/employeeschedule.component";
import { AddemployeeComponent } from "./paye/monthlyremittance/addemployee/addemployee.component";
import { UploademployeeComponent } from "./paye/monthlyremittance/uploademployee/uploademployee.component";
import { MyprofileComponent } from "./myprofile/myprofile.component";
import { CompanyprofileComponent } from "./profile/companyprofile/companyprofile.component";
import { AnnualprojectionlistComponent } from "./paye/annual projecction/annualprojectionlist/annualprojectionlist.component";
import { SchedulesComponent } from "./paye/monthlyremittance/schedules/schedules.component";
import { AssessmentsComponent } from "./paye/monthlyremittance/assessments/assessments.component";
import { UploadprojectionComponent } from "./paye/annual projecction/uploadprojection/uploadprojection.component";
import { ApprovedprojectionComponent } from "./paye/annual projecction/approvedprojection/approvedprojection.component";
import { AnnualreturnsComponent } from "./paye/annualreturns/annualreturns/annualreturns.component";
import { AnnualreturnschedulesComponent } from "./paye/annualreturns/annualreturnschedules/annualreturnschedules.component";
import { AnnualreturnassessmentsComponent } from "./paye/annualreturns/annualreturnassessments/annualreturnassessments.component";
import { AnnualreturnemployeesuploadComponent } from "./paye/annualreturns/annualreturnemployeesupload/annualreturnemployeesupload.component";
import { ReassessmentappealsComponent } from "./paye/annualreturns/reassessmentappeals/reassessmentappeals.component";
import { ReassessmentsComponent } from "./paye/annualreturns/reassessments/reassessments.component";
import { PendingprojectionComponent } from "./paye/annual projecction/pendingprojection/pendingprojection.component";
import { DeletedemployeesComponent } from "./profile/deletedemployees/deletedemployees.component";
import { PaymenthistoryComponent } from "./paye/reports/paymenthistory/paymenthistory.component";
import { ContactusComponent } from "./website/contactus/contactus.component";
import { AdminusersComponent } from "./paye/adminusers/adminusers.component";
import { AddcorporateComponent } from "./paye/addcorporate/addcorporate.component";
import { CorporatesComponent } from "./paye/corporates/corporates.component";
import { BulkcorporateuploadComponent } from "./paye/bulkcorporateupload/bulkcorporateupload.component";
import { OthercorporatesComponent } from "./paye/reports/othercorporates/othercorporates.component";
import { ViewreportsComponent } from "./paye/reports/viewreports/viewreports.component";
import { AssessmentreportsComponent } from "./paye/reports/assessmentreports/assessmentreports.component";
import { ReassessmentreportsComponent } from "./paye/reports/reassessmentreports/reassessmentreports.component";
import { AnnualassessmentreportsComponent } from "./paye/reports/annualassessmentreports/annualassessmentreports.component";
import { ProjectionreportsComponent } from "./paye/reports/projectionreports/projectionreports.component";
import { ActivitylogComponent } from "./paye/activitylog/activitylog.component";
import { PaidinvoicesComponent } from "./paye/Invoices/paidinvoices/paidinvoices.component";
import { UnpaidinvoicesComponent } from "./paye/Invoices/unpaidinvoices/unpaidinvoices.component";
import { CorporatetaxpayerreportsComponent } from "./paye/reports/corporatetaxpayerreports/corporatetaxpayerreports.component";
import { FiledeclarationComponent } from "./directassessment/filedeclaration/filedeclaration.component";
import { DeclarationsComponent } from "./directassessment/declarations/declarations.component";
import { RemindermanagementComponent } from "./directassessment/remindermanagement/remindermanagement.component";
import { IndividualsComponent } from "./directassessment/individuals/individuals.component";
import { IndividualschedulesComponent } from "./directassessment/individualschedules/individualschedules.component";
import { AnnualassessmentComponent } from "./directassessment/report/annualassessment/annualassessment.component";
import { DapaymenthistoryComponent } from "./directassessment/report/dapaymenthistory/dapaymenthistory.component";
import { IndividualtaxpayersComponent } from "./directassessment/report/individualtaxpayers/individualtaxpayers.component";
import { IndividualassessmentsComponent } from "./directassessment/individualassessments/individualassessments.component";
import { IndividualappealsComponent } from "./directassessment/individualappeals/individualappeals.component";
import { ReminderserverpageingComponent } from "./directassessment/reminderserverpageing/reminderserverpageing.component";
import { BuildingsComponent } from "./assets/buildings/buildings.component";
import { LandsComponent } from "./assets/lands/lands.component";
import { BusinessesComponent } from "./assets/businesses/businesses.component";
import { GeneratewhtassessmentComponent } from "./withholdingtax/generatewhtassessment/generatewhtassessment.component";
import { WhtassessmentsComponent } from "./withholdingtax/whtassessments/whtassessments.component";
import { WhtobjectionsComponent } from "./withholdingtax/whtobjections/whtobjections.component";
import { WhtpaymenthistoryComponent } from "./withholdingtax/whtpaymenthistory/whtpaymenthistory.component";
import { WhtassessmentsreportComponent } from "./withholdingtax/whtassessmentsreport/whtassessmentsreport.component";
import { GeneratestampassessmentComponent } from "./stampduty/generatestampassessment/generatestampassessment.component";
import { StampassessmentsComponent } from "./stampduty/stampassessments/stampassessments.component";
import { StampobjectionsComponent } from "./stampduty/stampobjections/stampobjections.component";
import { StampassessmentsreportComponent } from "./stampduty/stampassessmentsreport/stampassessmentsreport.component";
import { GeneratecapitalgainassessmentComponent } from "./capitalgain/generatecapitalgainassessment/generatecapitalgainassessment.component";
import { CapitalgainassessmentsComponent } from "./capitalgain/capitalgainassessments/capitalgainassessments.component";
import { CapitalgainobjectionsComponent } from "./capitalgain/capitalgainobjections/capitalgainobjections.component";
import { CapitalgainassessmentsreportComponent } from "./capitalgain/capitalgainassessmentsreport/capitalgainassessmentsreport.component";
import { CapitalgainpaymenthistoryComponent } from "./capitalgain/capitalgainpaymenthistory/capitalgainpaymenthistory.component";
import { GeneratelandchargeassessmentComponent } from "./landcharge/generatelandchargeassessment/generatelandchargeassessment.component";
import { LandchargeassessmentsComponent } from "./landcharge/landchargeassessments/landchargeassessments.component";
import { LandchargeobjectionsComponent } from "./landcharge/landchargeobjections/landchargeobjections.component";
import { GeneratebusinesspremisesassessmentComponent } from "./businesspremises/generatebusinesspremisesassessment/generatebusinesspremisesassessment.component";
import { BusinesspremisesassessmentsComponent } from "./businesspremises/businesspremisesassessments/businesspremisesassessments.component";
import { StatemdasComponent } from './mda/statemdas/statemdas.component';
import { MdaassessmentsComponent } from './mda/mdaassessments/mdaassessments.component';
import { LinkmdastorevenueComponent } from './mda/linkmdastorevenue/linkmdastorevenue.component';
import { RevenuechartsComponent } from './mda/revenuecharts/revenuecharts.component';
import { MdaobjectionsComponent } from './mda/mdaobjections/mdaobjections.component';
import { StatesupervisorymdasComponent } from './mda/statesupervisorymdas/statesupervisorymdas.component';
import { VehiclesComponent } from './assets/vehicles/vehicles.component';
import { NumberplateinventoryComponent } from './mva/numberplateinventory/numberplateinventory.component';
import { MvaassessmentsComponent } from './mva/mvaassessments/mvaassessments.component';
import { AssessvehicleComponent } from './mva/assessvehicle/assessvehicle.component';
import { VioapprovalsComponent } from './mva/vioapprovals/vioapprovals.component';
import { GeneratedocumentsComponent } from './mva/generatedocuments/generatedocuments.component';
import { MdareportsComponent } from './mda/reports/mdareports/mdareports.component';
import { MdaassessmentreportsComponent } from './mda/reports/mdaassessmentreports/mdaassessmentreports.component';
import { AssessmentcollectionComponent } from './mda/reports/assessmentcollection/assessmentcollection.component';
import { RoadworthinessstatusComponent } from './mva/roadworthinessstatus/roadworthinessstatus.component';
import { ViopageComponent } from './mva/viopage/viopage.component';
import { ApproveroadworthinessComponent } from './mva/approveroadworthiness/approveroadworthiness.component';
import { RoadworthinessvehiclelistComponent } from './mva/roadworthinessvehiclelist/roadworthinessvehiclelist.component';
import { VehicleinspectiontestComponent } from './mva/vehicleinspectiontest/vehicleinspectiontest.component';
import { RoadworthinessrequestComponent } from './mva/roadworthinessrequest/roadworthinessrequest.component';
import { InventorylevelComponent } from './mva/inventorylevel/inventorylevel.component';
import { AllocateplateComponent } from './mva/allocateplate/allocateplate.component';
import { UploadplateComponent } from './mva/uploadplate/uploadplate.component';
import { AssignplateComponent } from './mva/assignplate/assignplate.component';
import { ReviseplateallocationComponent } from './mva/reviseplateallocation/reviseplateallocation.component';
import { AssessmentengineComponent } from './mva/assessmentengine/assessmentengine.component';
import { MdaexternalreportsComponent } from './mda/reports/mdaexternalreports/mdaexternalreports.component';
import { MdapaymentItemsComponent } from './mda/reports/mdapayItemReports/mdapayment-items/mdapayment-items.component';
import { ReportsMdaComponent } from "./mda/reports-mda/reports-mda.component";
import { MdareportsNewComponent } from "./mda/mdareports/mdareports.component";
import { TelecomAssessmentsComponent } from "./telecom/telecom-assessments/telecom-assessments.component";
import { TelecomAssetValuesComponent } from "./telecom/telecom-asset-values/telecom-asset-values.component";


const routes: Routes = [
  { path: "", redirectTo: "login", pathMatch: "full" },
  { path: "dashboard", component: DashboardComponent, children: [] },
  {
    path: "useractivities",
    component: UseractivitiesComponent,
    data: { title: "Activity Logs" },
  },
  {
    path: "diplayuser",
    component: DisplayuserComponent,
  },
  {
    path: "adduser",
    component: AdduserComponent,
  },
  { path: "edit/:id", component: EditComponent },
  { path: "delete/:id", component: DeleteComponent },

  { path: "login", component: LoginComponent },
  //{path: 'signup', component: SignupComponent},
  { path: "logout", component: LogoutComponent },
  { path: "forgotpassword", component: ForgotpasswordComponent },
  { path: "resetpassword", component: ResetpasswordComponent },
  { path: "paymenthistory", component: PaymenthistoryComponent },
  { path: "deletedemployees", component: DeletedemployeesComponent },

  { path: "filedeclaration", component: FiledeclarationComponent },
  { path: "declarations", component: DeclarationsComponent },
  { path: "annualassessment", component: AnnualassessmentComponent },
  { path: "da-paymenthistory", component: DapaymenthistoryComponent },
  { path: "individualtaxpayers", component: IndividualtaxpayersComponent },

  { path: "companyprofile/:id", component: CompanyprofileComponent },

  { path: "myprofile/:id", component: MyprofileComponent },
  { path: "displayuser", component: DisplayuserComponent },
  { path: "projectionlist", component: AnnualprojectionlistComponent },
  { path: "approvedprojection", component: ApprovedprojectionComponent },
  { path: "pendingprojection", component: PendingprojectionComponent },
  { path: "uploadprojection", component: UploadprojectionComponent },
  { path: "changepassword", component: ChangepasswordComponent },

  { path: "faq", component: FaqComponent },
  { path: "contactus", component: ContactusComponent },
  // {path: 'allcases', component: AllcasesComponent},
  { path: "notification", component: NotificationComponent },
  { path: "verifyotp", component: VerifyotpComponent },
  { path: "employeeschedule", component: EmployeescheduleComponent },
  { path: "addemployee", component: AddemployeeComponent },
  { path: "bulkemployee", component: UploademployeeComponent },
  { path: "schedules", component: SchedulesComponent },
  { path: "assessments", component: AssessmentsComponent },
  { path: "annualreturns", component: AnnualreturnsComponent },
  { path: "annualreturnschedules", component: AnnualreturnschedulesComponent },
  {
    path: "annualreturnassessments",
    component: AnnualreturnassessmentsComponent,
  },
  {
    path: "annualreturnemployeesupload",
    component: AnnualreturnemployeesuploadComponent,
  },
  { path: "reassessments", component: ReassessmentsComponent },
  { path: "reassessmentappeals", component: ReassessmentappealsComponent },
  { path: "adminusers", component: AdminusersComponent },
  { path: "addcorporate", component: AddcorporateComponent },
  { path: "corporates", component: CorporatesComponent },
  { path: "bulkcorporateupload", component: BulkcorporateuploadComponent },
  { path: "othercorporates", component: OthercorporatesComponent },
  { path: "viewreports", component: ViewreportsComponent },
  { path: "assessmentreports", component: AssessmentreportsComponent },
  { path: "reassessmentreports", component: ReassessmentreportsComponent },
  {
    path: "annualassessmentreports",
    component: AnnualassessmentreportsComponent,
  },
  { path: "projectionreports", component: ProjectionreportsComponent },
  { path: "activitylog", component: ActivitylogComponent },
  { path: "paidinvoices", component: PaidinvoicesComponent },
  { path: "unpaidinvoices", component: UnpaidinvoicesComponent },
  { path: "corporatereport", component: CorporatetaxpayerreportsComponent },
  { path: "individuals", component: IndividualsComponent },
  { path: "individualschedules", component: IndividualschedulesComponent },
  { path: "individualassessments", component: IndividualassessmentsComponent },
  { path: "individualappeals", component: IndividualappealsComponent },
  { path: "remindermanagement", component: ReminderserverpageingComponent },
  { path: "remindermanagement-client", component: RemindermanagementComponent },

  { path: "businesses", component: BusinessesComponent },
  { path: "buildings", component: BuildingsComponent },
  { path: "lands", component: LandsComponent },
  { path: "vehicles", component: VehiclesComponent },

  { path: "generatewhtassessment", component: GeneratewhtassessmentComponent },
  { path: "whtassessments", component: WhtassessmentsComponent },
  { path: "whtobjections", component: WhtobjectionsComponent },
  { path: "whtpaymenthistory", component: WhtpaymenthistoryComponent },
  { path: "whtassessmentsreport", component: WhtassessmentsreportComponent },

  {
    path: "generatestampassessment",
    component: GeneratestampassessmentComponent,
  },
  { path: "stampassessments", component: StampassessmentsComponent },
  { path: "stampobjections", component: StampobjectionsComponent },
  { path: "stamppaymenthistory", component: StamppaymenthistoryComponent },
  {
    path: "stampassessmentsreport",
    component: StampassessmentsreportComponent,
  },

  {
    path: "generatecapitalgainassessment",
    component: GeneratecapitalgainassessmentComponent,
  },
  {
    path: "capitalgainassessments",
    component: CapitalgainassessmentsComponent,
  },
  { path: "capitalgainobjections", component: CapitalgainobjectionsComponent },

  {
    path: "capitalgainassessmentsreport",
    component: CapitalgainassessmentsreportComponent,
  },

  {
    path: "capitalgainpaymenthistory",
    component: CapitalgainpaymenthistoryComponent,
  },

  {
    path: "generatelandchargeassessment",
    component: GeneratelandchargeassessmentComponent,
  },
  { path: "landchargeassessments", component: LandchargeassessmentsComponent },
  { path: "landchargeobjections", component: LandchargeobjectionsComponent },

  {
    path: "generatebusinesspremisesassessment",
    component: GeneratebusinesspremisesassessmentComponent,
  },
  {
    path: "businesspremisesassessments",
    component: BusinesspremisesassessmentsComponent,
  },

  {
    path: "taxclearancecertificateapplication",
    component: TaxclearancecertificateapplicationComponent,
  },
  {
    path: "taxclearancecertificateawaitingapproval",
    component: TaxclearancecertificateawaitingapprovalComponent,
  },
  {
    path: "taxclearancecertificateapproved",
    component: TaxclearancecertificateapprovedComponent,
  },
  {
    path: "taxclearancecertificatedeclined",
    component: TaxclearancecertificatedeclinedComponent,
  },
  {
    path: "statemdas",
    component: StatemdasComponent,
  },
  {
    path: "revenuecharts",
    component: RevenuechartsComponent,
  },
  {
    path: "linkmdastorevenue",
    component: LinkmdastorevenueComponent,
  },
  {
    path: "mdaassessments",
    component: MdaassessmentsComponent,
  },

  {
    path: "mdaobjections",
    component: MdaobjectionsComponent,
  },

  {
    path: "mda-reports",
    component: MdareportsNewComponent,
  },

  { path: "telecom-assessments", component: TelecomAssessmentsComponent },
  { path: "telecom-asset-values", component: TelecomAssetValuesComponent },

  {
    path: "statesupervisorymdas",
    component: StatesupervisorymdasComponent,
  },

  { path: "numberplateinventory", component: NumberplateinventoryComponent },
  { path: "mvaassessments", component: MvaassessmentsComponent },
  { path: "assessvehicle", component: AssessvehicleComponent },
  { path: "vioapprovals", component: VioapprovalsComponent },
  { path: "generatedocuments", component: GeneratedocumentsComponent },
  { path: "roadworthinessstatus", component: RoadworthinessstatusComponent },
  { path: "viopage", component: ViopageComponent },
  { path: "approveroadworthiness", component: ApproveroadworthinessComponent },
  {
    path: "roadworthinessvehiclelist",
    component: RoadworthinessvehiclelistComponent,
  },
  { path: "vehicleinspectiontest", component: VehicleinspectiontestComponent },
  { path: "roadworthinessrequest", component: RoadworthinessrequestComponent },

  { path: "mdareports", component: MdareportsComponent },
  { path: "assessmentcollection", component: AssessmentcollectionComponent },
  { path: "assessmentreports", component: AssessmentreportsComponent },

  { path: "inventorylevel", component: InventorylevelComponent },
  { path: "allocateplate", component: AllocateplateComponent },
  { path: "uploadplate", component: UploadplateComponent },
  { path: "assignplate", component: AssignplateComponent },
  { path: "reviseplateallocation", component: ReviseplateallocationComponent },

  { path: "assessmentengine", component: AssessmentengineComponent },

  { path: "mdaexternaltransactions", component: MdaexternalreportsComponent },

  { path: "mdapaymentitem", component: MdapaymentItemsComponent },

  { path: "**", component: PagenotfoundComponent },
];

@NgModule({
  imports: [RouterModule.forRoot(routes)],
  exports: [RouterModule],
})
export class AppRoutingModule {}
