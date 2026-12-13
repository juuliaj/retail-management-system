import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';

export interface Transaction {
  id: string;
  placement: string;
  version: number;
  replicationStatus: string;
  lastError?: string | null;
  data: Record<string, unknown>;
  source?: string;
}

export interface Dashboard {
  postgresRecords: number;
  mongodbRecords: number;
  placements: Record<string, number>;
  replication: Record<string, number>;
}

export interface ReplicationJob {
  id: number;
  transactionId: string;
  targetVersion: number;
  status: string;
  attempts: number;
  lastError?: string | null;
  updatedAt: string;
}

export interface PageResult<T> {
  items: T[];
  total: number;
  page: number;
  perPage: number;
}

@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);

  dashboard(): Observable<Dashboard> {
    return this.http.get<Dashboard>('/api/dashboard');
  }

  search(store: string, query: string, page: number): Observable<PageResult<Transaction>> {
    const params = new HttpParams().set('store', store).set('q', query).set('page', page);
    return this.http.get<PageResult<Transaction>>('/api/transactions', { params });
  }

  transaction(id: string): Observable<Transaction> {
    return this.http.get<Transaction>(`/api/transactions/${encodeURIComponent(id)}`);
  }

  update(id: string, data: Record<string, unknown>): Observable<Transaction> {
    return this.http.put<Transaction>(`/api/transactions/${encodeURIComponent(id)}`, data);
  }

  replication(page: number): Observable<PageResult<ReplicationJob>> {
    const params = new HttpParams().set('page', page);
    return this.http.get<PageResult<ReplicationJob>>('/api/replication/status', { params });
  }
}
