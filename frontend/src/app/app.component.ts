import { CommonModule } from '@angular/common';
import { Component, OnInit, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ApiService, Dashboard, ReplicationJob, Transaction } from './api.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="shell">
      <header class="topbar">
        <div class="brand">Retail Sales Management System</div>
        <div class="topbar-spacer"></div>
        <span class="system-state"><i></i> System online</span>
      </header>

      <main>
        <section class="page-heading">
          <div>
            <p class="eyebrow">DATA OPERATIONS</p>
            <h1>Sales overview</h1>
            <p class="muted">Search, inspect and maintain transaction records across your data stores.</p>
          </div>
          <button class="refresh-button" (click)="refresh()">↻ <span>Refresh data</span></button>
        </section>

        <p class="error-banner" *ngIf="error">{{ error }}</p>

        <section class="stats-grid" *ngIf="dashboard as stats">
          <article class="stat-card">
            <div class="stat-top"><span>PostgreSQL records</span><span class="db-icon pg">P</span></div>
            <strong>{{ stats.postgresRecords | number }}</strong>
            <small>PostgreSQL-only + shared</small>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span>MongoDB records</span><span class="db-icon mongo">M</span></div>
            <strong>{{ stats.mongodbRecords | number }}</strong>
            <small>MongoDB-only + shared</small>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span>Shared records</span><span class="db-icon shared">↔</span></div>
            <strong>{{ stats.placements['shared'] || 0 | number }}</strong>
            <small>Present in both databases</small>
          </article>
          <article class="stat-card">
            <div class="stat-top"><span>Replication issues</span><span class="db-icon issue">!</span></div>
            <strong>{{ stats.replication['failed'] || 0 | number }}</strong>
            <small>Failed syncs need attention</small>
          </article>
        </section>

        <section class="workspace">
          <div class="panel transactions-panel">
            <div class="panel-heading">
              <div><h2>Transactions</h2><p class="muted">Search records by any field or value</p></div>
              <span class="result-count">{{ transactionTotal }} results</span>
            </div>
            <form class="search-bar" (ngSubmit)="search()">
              <span class="search-icon">⌕</span>
              <input name="query" [(ngModel)]="query" placeholder="Search transactions..." aria-label="Search transactions">
              <select name="store" [ngModel]="store" (ngModelChange)="onStoreChange($event)" aria-label="Choose database">
                <option value="all">All databases</option>
                <option value="postgres">PostgreSQL</option>
                <option value="mongodb">MongoDB</option>
              </select>
              <button type="submit">Search</button>
            </form>

            <div class="table-wrap">
              <table>
                <thead><tr><th>TRANSACTION</th><th>PLACEMENT</th><th>STATUS</th><th>VERSION</th><th></th></tr></thead>
                <tbody>
                  <tr *ngFor="let item of transactions" [class.selected]="selected?.id === item.id">
                    <td><strong>{{ item.data['Transaction_ID'] || item.data['Transaction ID'] || item.data['transaction_id'] || item.id.slice(0, 12) }}</strong><small>{{ summary(item.data) }}</small></td>
                    <td><span class="placement">{{ item.placement }}</span></td>
                    <td><span class="status" [class.failed]="item.replicationStatus === 'failed'" [class.pending]="item.replicationStatus === 'pending'">{{ item.replicationStatus }}</span></td>
                    <td>v{{ item.version }}</td>
                    <td><button class="text-button" (click)="select(item)">View</button></td>
                  </tr>
                  <tr *ngIf="transactions.length === 0"><td colspan="5" class="empty-state">No transactions found. Check the search or import the CSV file.</td></tr>
                </tbody>
              </table>
            </div>
            <div class="pagination">
              <span>Showing {{ transactionStart }}–{{ transactionEnd }} of {{ transactionTotal }}</span>
              <div class="pagination-controls">
                <button [disabled]="transactionPage <= 1" (click)="changeTransactionPage(-1)">Previous</button>
                <span>Page {{ transactionPage }} of {{ transactionPageCount }}</span>
                <button [disabled]="transactionPage >= transactionPageCount" (click)="changeTransactionPage(1)">Next</button>
              </div>
            </div>
          </div>

          <aside class="panel detail-panel">
            <ng-container *ngIf="selected; else emptyDetail">
              <div class="panel-heading">
                <div><p class="eyebrow">TRANSACTION DETAIL</p><h2>{{ selected.id.slice(0, 16) }}</h2></div>
                <button class="icon-button" aria-label="Close details" (click)="selected = null">×</button>
              </div>
              <div class="detail-meta"><span>{{ selected.placement }}</span><span>Version {{ selected.version }}</span></div>
              <label class="field-label" for="payload">Record data (JSON)</label>
              <textarea id="payload" [(ngModel)]="editJson" spellcheck="false"></textarea>
              <p class="error-inline" *ngIf="editError">{{ editError }}</p>
              <p class="muted sync-note" *ngIf="selected.lastError">Last sync error: {{ selected.lastError }}</p>
              <button class="save-button" [disabled]="saving" (click)="save()">{{ saving ? 'Saving…' : 'Save changes' }}</button>
            </ng-container>
            <ng-template #emptyDetail>
              <div class="detail-empty"><span class="empty-glyph">↖</span><h3>Select a transaction</h3><p class="muted">Choose a search result to inspect or edit its data.</p></div>
            </ng-template>
          </aside>
        </section>

        <section class="panel replication-panel">
          <div class="panel-heading">
            <div><h2>Replication activity</h2><p class="muted">Recent updates for records stored in both databases</p></div>
            <span class="result-count">{{ replicationTotal }} jobs</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>TRANSACTION</th><th>TARGET VERSION</th><th>STATUS</th><th>ATTEMPTS</th><th>LAST UPDATED</th></tr></thead>
              <tbody>
                <tr *ngFor="let job of jobs">
                  <td><strong>{{ job.transactionId.slice(0, 16) }}</strong><small *ngIf="job.lastError" class="job-error">{{ job.lastError }}</small></td>
                  <td>v{{ job.targetVersion }}</td>
                  <td><span class="status" [class.failed]="job.status === 'failed'" [class.pending]="job.status === 'pending'">{{ job.status }}</span></td>
                  <td>{{ job.attempts }}</td><td>{{ job.updatedAt | date:'short' }}</td>
                </tr>
                <tr *ngIf="jobs.length === 0"><td colspan="5" class="empty-state">No replication jobs yet.</td></tr>
              </tbody>
            </table>
          </div>
          <div class="pagination">
            <span>Showing {{ replicationStart }}–{{ replicationEnd }} of {{ replicationTotal }}</span>
            <div class="pagination-controls">
              <button [disabled]="replicationPage <= 1" (click)="changeReplicationPage(-1)">Previous</button>
              <span>Page {{ replicationPage }} of {{ replicationPageCount }}</span>
              <button [disabled]="replicationPage >= replicationPageCount" (click)="changeReplicationPage(1)">Next</button>
            </div>
          </div>
        </section>
      </main>
      <footer>Retail Sales Management System <span>·</span> PostgreSQL + MongoDB transaction manager</footer>
    </div>
  `,
})
export class AppComponent implements OnInit {
  readonly transactionPageSize = 10;
  readonly replicationPageSize = 10;
  private readonly api = inject(ApiService);
  dashboard: Dashboard | null = null;
  transactions: Transaction[] = [];
  jobs: ReplicationJob[] = [];
  transactionPage = 1;
  transactionTotal = 0;
  replicationPage = 1;
  replicationTotal = 0;
  selected: Transaction | null = null;
  query = '';
  store = 'all';
  editJson = '';
  error = '';
  editError = '';
  saving = false;

  ngOnInit(): void {
    this.refresh();
  }

  refresh(): void {
    this.error = '';
    this.api.dashboard().subscribe({
      next: (value) => this.dashboard = value,
      error: () => this.error = 'Could not load dashboard. Is the API running?',
    });
    this.loadReplication();
    this.loadTransactions();
  }

  search(): void {
    this.transactionPage = 1;
    this.loadTransactions();
  }

  onStoreChange(store: string): void {
    this.store = store;
    this.search();
  }

  changeTransactionPage(offset: number): void {
    const page = this.transactionPage + offset;
    if (page >= 1 && page <= this.transactionPageCount) {
      this.transactionPage = page;
      this.loadTransactions();
    }
  }

  changeReplicationPage(offset: number): void {
    const page = this.replicationPage + offset;
    if (page >= 1 && page <= this.replicationPageCount) {
      this.replicationPage = page;
      this.loadReplication();
    }
  }

  get transactionPageCount(): number {
    return Math.max(1, Math.ceil(this.transactionTotal / this.transactionPageSize));
  }

  get replicationPageCount(): number {
    return Math.max(1, Math.ceil(this.replicationTotal / this.replicationPageSize));
  }

  get transactionStart(): number {
    return this.transactionTotal === 0 ? 0 : (this.transactionPage - 1) * this.transactionPageSize + 1;
  }

  get transactionEnd(): number {
    return Math.min(this.transactionPage * this.transactionPageSize, this.transactionTotal);
  }

  get replicationStart(): number {
    return this.replicationTotal === 0 ? 0 : (this.replicationPage - 1) * this.replicationPageSize + 1;
  }

  get replicationEnd(): number {
    return Math.min(this.replicationPage * this.replicationPageSize, this.replicationTotal);
  }

  private loadTransactions(): void {
    this.api.search(this.store, this.query, this.transactionPage).subscribe({
      next: (value) => {
        this.transactions = value.items;
        this.transactionTotal = value.total;
      },
      error: () => this.error = 'Transaction search failed.',
    });
  }

  private loadReplication(): void {
    this.api.replication(this.replicationPage).subscribe({
      next: (value) => {
        this.jobs = value.items;
        this.replicationTotal = value.total;
      },
      error: () => this.error = 'Could not load replication status.',
    });
  }

  select(item: Transaction): void {
    this.api.transaction(item.id).subscribe({
      next: (value) => {
        this.selected = value;
        this.editJson = JSON.stringify(value.data, null, 2);
        this.editError = '';
      },
      error: () => this.error = 'Could not load transaction details.',
    });
  }

  save(): void {
    if (!this.selected) return;
    let data: unknown;
    try {
      data = JSON.parse(this.editJson);
    } catch {
      this.editError = 'Enter valid JSON before saving.';
      return;
    }
    if (typeof data !== 'object' || data === null || Array.isArray(data)) {
      this.editError = 'Transaction data must be a JSON object.';
      return;
    }
    this.saving = true;
    this.editError = '';
    this.api.update(this.selected.id, data as Record<string, unknown>).subscribe({
      next: (value) => {
        this.selected = value;
        this.editJson = JSON.stringify(value.data, null, 2);
        this.saving = false;
        this.refresh();
      },
      error: (error: { error?: { error?: string } }) => {
        this.editError = error.error?.error ?? 'Unable to save this transaction.';
        this.saving = false;
        this.refresh();
      },
    });
  }

  summary(data: Record<string, unknown>): string {
    return Object.entries(data).slice(0, 3).map(([key, value]) => `${key}: ${String(value)}`).join(' · ');
  }
}
