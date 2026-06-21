import { Component, OnInit } from "@angular/core";

type RevenueType = "Prepaid" | "Postpaid";

interface TelecomRevenueRecord {
  date: string;
  revenueType: RevenueType;
  category: string;
  userId: string;
  accountId: string;
  filedOnTime: boolean;
  paidOnTime: boolean;
  auditedCompliant: boolean;
  isActiveAccount: boolean;
  daysToCollect: number;
  subscribersBase: number;
  subscribersNew: number;
  subscribersChurned: number;
  collected: number;
  assessed: number;
}

type FilterPreset = "last_day" | "last_week" | "last_month" | "date_range";

@Component({
  selector: "app-telecom-assessments",
  templateUrl: "./telecom-assessments.component.html",
  styleUrls: ["./telecom-assessments.component.css"],
})
export class TelecomAssessmentsComponent implements OnInit {
  allRecords: TelecomRevenueRecord[] = [];
  filteredRecords: TelecomRevenueRecord[] = [];

  selectedPreset: FilterPreset = "last_week";
  startDate = "";
  endDate = "";

  totalTaxRevenueCollected = 0;
  prepaidRevenue = 0;
  postpaidRevenue = 0;
  averageTaxPerUser = 0;
  forecastRevenue = 0;
  revenueVsForecastPercent = 0;
  monthlyGrowthPercent = 0;
  quarterlyGrowthPercent = 0;
  categoryTotals: Array<{ category: string; amount: number }> = [];
  filingComplianceRate = 0;
  paymentComplianceRate = 0;
  overdueFilings = 0;
  auditComplianceRate = 0;
  subscriberChurnRate = 0;
  subscriberGrowthRate = 0;
  activeTaxAccounts = 0;
  averageTimeToCollect = 0;
  allTimePaymentRate = 0;
  daysSalesOutstandingTaxes = 0;

  ngOnInit(): void {
    this.seedStaticData();
    this.applyFilters();
  }

  onPresetChange(preset: FilterPreset) {
    this.selectedPreset = preset;
    this.applyFilters();
  }

  onDateRangeChange() {
    if (this.selectedPreset === "date_range") {
      this.applyFilters();
    }
  }

  private seedStaticData() {
    const today = new Date();
    this.allRecords = [];

    const categories = ["Regulatory Fees", "License Renewal", "Spectrum Usage", "Infrastructure Levy"];

    // Static synthetic data for dashboard demonstrations.
    for (let i = 0; i < 365; i++) {
      const date = new Date(today);
      date.setDate(today.getDate() - i);
      const dateString = this.toDateString(date);

      const prepaidCollected = 185000 + (i % 7) * 8500 + (i % 3) * 3200;
      const postpaidCollected = 240000 + (i % 5) * 11000 + (i % 4) * 4100;

      this.allRecords.push({
        date: dateString,
        revenueType: "Prepaid",
        category: categories[i % categories.length],
        userId: `TEL-U${((i % 40) + 1).toString().padStart(3, "0")}`,
        accountId: `TACC-${((i % 55) + 1).toString().padStart(4, "0")}`,
        filedOnTime: i % 6 !== 0,
        paidOnTime: i % 5 !== 0,
        auditedCompliant: i % 8 !== 0,
        isActiveAccount: i % 9 !== 0,
        daysToCollect: 4 + (i % 5),
        subscribersBase: 50000 + (i % 30) * 120,
        subscribersNew: 130 + (i % 6) * 14,
        subscribersChurned: 75 + (i % 5) * 9,
        collected: prepaidCollected,
        assessed: prepaidCollected + 12000,
      });

      this.allRecords.push({
        date: dateString,
        revenueType: "Postpaid",
        category: categories[(i + 1) % categories.length],
        userId: `TEL-U${((i % 40) + 1).toString().padStart(3, "0")}`,
        accountId: `TACC-${((i % 55) + 1).toString().padStart(4, "0")}`,
        filedOnTime: i % 7 !== 0,
        paidOnTime: i % 6 !== 0,
        auditedCompliant: i % 9 !== 0,
        isActiveAccount: i % 10 !== 0,
        daysToCollect: 5 + (i % 6),
        subscribersBase: 52000 + (i % 28) * 130,
        subscribersNew: 150 + (i % 7) * 12,
        subscribersChurned: 82 + (i % 6) * 8,
        collected: postpaidCollected,
        assessed: postpaidCollected + 15000,
      });
    }

    this.startDate = this.toDateString(this.subtractDays(today, 6));
    this.endDate = this.toDateString(today);
  }

  private applyFilters() {
    const today = new Date();
    let fromDate: Date;
    let toDate: Date = new Date(today);

    if (this.selectedPreset === "last_day") {
      fromDate = new Date(today);
    } else if (this.selectedPreset === "last_week") {
      fromDate = this.subtractDays(today, 6);
    } else if (this.selectedPreset === "last_month") {
      fromDate = this.subtractDays(today, 29);
    } else {
      if (!this.startDate || !this.endDate) {
        this.filteredRecords = [];
        this.computeKpis();
        return;
      }

      fromDate = new Date(this.startDate);
      toDate = new Date(this.endDate);

      if (fromDate > toDate) {
        this.filteredRecords = [];
        this.computeKpis();
        return;
      }
    }

    const from = this.toDateString(fromDate);
    const to = this.toDateString(toDate);

    this.filteredRecords = this.allRecords.filter((row) => row.date >= from && row.date <= to);
    this.computeKpis();
  }

  private computeKpis() {
    this.totalTaxRevenueCollected = this.filteredRecords.reduce((sum, row) => sum + row.collected, 0);
    this.prepaidRevenue = this.filteredRecords
      .filter((row) => row.revenueType === "Prepaid")
      .reduce((sum, row) => sum + row.collected, 0);
    this.postpaidRevenue = this.filteredRecords
      .filter((row) => row.revenueType === "Postpaid")
      .reduce((sum, row) => sum + row.collected, 0);

    const uniqueUsers = new Set(this.filteredRecords.map((row) => row.userId)).size;
    this.averageTaxPerUser = uniqueUsers > 0 ? this.totalTaxRevenueCollected / uniqueUsers : 0;

    const forecastPerDay = 470000;
    const activeDays = new Set(this.filteredRecords.map((row) => row.date)).size;
    this.forecastRevenue = forecastPerDay * activeDays;
    this.revenueVsForecastPercent =
      this.forecastRevenue > 0 ? ((this.totalTaxRevenueCollected - this.forecastRevenue) / this.forecastRevenue) * 100 : 0;

    const categoryMap = new Map<string, number>();
    this.filteredRecords.forEach((row) => {
      categoryMap.set(row.category, (categoryMap.get(row.category) || 0) + row.collected);
    });
    this.categoryTotals = Array.from(categoryMap.entries())
      .map(([category, amount]) => ({ category, amount }))
      .sort((a, b) => b.amount - a.amount);

    this.monthlyGrowthPercent = this.getMonthlyGrowthPercent();
    this.quarterlyGrowthPercent = this.getQuarterlyGrowthPercent();

    const recordCount = this.filteredRecords.length;
    if (recordCount > 0) {
      this.filingComplianceRate =
        (this.filteredRecords.filter((row) => row.filedOnTime).length / recordCount) * 100;
      this.paymentComplianceRate =
        (this.filteredRecords.filter((row) => row.paidOnTime).length / recordCount) * 100;
      this.overdueFilings = this.filteredRecords.filter((row) => !row.filedOnTime).length;
      this.auditComplianceRate =
        (this.filteredRecords.filter((row) => row.auditedCompliant).length / recordCount) * 100;
      this.activeTaxAccounts = new Set(
        this.filteredRecords.filter((row) => row.isActiveAccount).map((row) => row.accountId)
      ).size;
      this.averageTimeToCollect =
        this.filteredRecords.reduce((sum, row) => sum + row.daysToCollect, 0) / recordCount;

      const base = this.filteredRecords.reduce((sum, row) => sum + row.subscribersBase, 0);
      const added = this.filteredRecords.reduce((sum, row) => sum + row.subscribersNew, 0);
      const churned = this.filteredRecords.reduce((sum, row) => sum + row.subscribersChurned, 0);

      this.subscriberChurnRate = base + added > 0 ? (churned / (base + added)) * 100 : 0;
      this.subscriberGrowthRate = base > 0 ? ((added - churned) / base) * 100 : 0;

      const outstanding = this.filteredRecords.reduce((sum, row) => sum + (row.assessed - row.collected), 0);
      const activeDays = Math.max(new Set(this.filteredRecords.map((row) => row.date)).size, 1);
      const avgDailyCollected = this.totalTaxRevenueCollected / activeDays;
      this.daysSalesOutstandingTaxes = avgDailyCollected > 0 ? outstanding / avgDailyCollected : 0;
    } else {
      this.filingComplianceRate = 0;
      this.paymentComplianceRate = 0;
      this.overdueFilings = 0;
      this.auditComplianceRate = 0;
      this.subscriberChurnRate = 0;
      this.subscriberGrowthRate = 0;
      this.activeTaxAccounts = 0;
      this.averageTimeToCollect = 0;
      this.daysSalesOutstandingTaxes = 0;
    }

    const allAssessed = this.allRecords.reduce((sum, row) => sum + row.assessed, 0);
    const allCollected = this.allRecords.reduce((sum, row) => sum + row.collected, 0);
    this.allTimePaymentRate = allAssessed > 0 ? (allCollected / allAssessed) * 100 : 0;
  }

  private getMonthlyGrowthPercent(): number {
    const monthly = new Map<string, number>();
    this.allRecords.forEach((row) => {
      const key = row.date.slice(0, 7);
      monthly.set(key, (monthly.get(key) || 0) + row.collected);
    });

    const keys = Array.from(monthly.keys()).sort();
    if (keys.length < 2) return 0;

    const current = monthly.get(keys[keys.length - 1]) || 0;
    const previous = monthly.get(keys[keys.length - 2]) || 0;
    if (previous === 0) return 0;

    return ((current - previous) / previous) * 100;
  }

  private getQuarterlyGrowthPercent(): number {
    const quarterly = new Map<string, number>();
    this.allRecords.forEach((row) => {
      const d = new Date(row.date);
      const quarter = Math.floor(d.getMonth() / 3) + 1;
      const key = `${d.getFullYear()}-Q${quarter}`;
      quarterly.set(key, (quarterly.get(key) || 0) + row.collected);
    });

    const keys = Array.from(quarterly.keys()).sort();
    if (keys.length < 2) return 0;

    const current = quarterly.get(keys[keys.length - 1]) || 0;
    const previous = quarterly.get(keys[keys.length - 2]) || 0;
    if (previous === 0) return 0;

    return ((current - previous) / previous) * 100;
  }

  private subtractDays(base: Date, days: number): Date {
    const date = new Date(base);
    date.setDate(base.getDate() - days);
    return date;
  }

  private toDateString(date: Date): string {
    return date.toISOString().slice(0, 10);
  }
}
