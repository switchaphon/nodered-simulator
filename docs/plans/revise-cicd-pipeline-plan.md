# Revised CI/CD Pipeline Plan: Internet Inbound Traffic Routing

**Project:** Node-RED Water Management Simulator
**Date:** February 2, 2026
**Status:** Ready for Deployment

---

## Overview

This document outlines the implementation plan for exposing the Node-RED simulator and Web UI to internet traffic via Kubernetes with Traefik ingress routing.

### Target Architecture

| Subdomain | Internet Port | NodePort | Backend Service | Backend Port |
|-----------|---------------|----------|-----------------|--------------|
| `admin-${BASE_ENDPOINT_URL}` | 80 | 30001 | Web UI (Laravel) | 80 |
| `admin-${BASE_ENDPOINT_URL}` | 443 | 30002 | Web UI (Laravel) | 443 |
| `mqtt-${BASE_ENDPOINT_URL}` | 1880 | 30003 | Node-RED | 1880 |

**Note:** MQTT routing through Traefik is NOT required. Node-RED connects **outbound** to the external MQTT broker directly via internet (configured in flows.json).

---

## Phase 1: Prerequisites & Configuration

> **Status:** ✅ COMPLETED
>
> **Files Created:**
> - `scripts/check-prerequisites.sh` - Automated prerequisites checker
> - `config/deployment-env.example` - Environment variables template
> - `web-ui/` directory created
> - `nodered/` directory created

### Task 1.1: Verify Traefik CRD Installation
**Priority:** Critical
**Effort:** Low
**Status:** ✅ Verified - All CRDs present in `kubernetescrd/`

**Automated Check:**
```bash
./scripts/check-prerequisites.sh
```

**Manual Steps:**
1. SSH into Kubernetes cluster
2. Run verification command:
   ```bash
   kubectl get crd | grep traefik
   ```
3. Confirm these CRDs exist:
   - `ingressroutes.traefik.io` ✅
   - `ingressroutetcps.traefik.io` ✅
   - `middlewares.traefik.io` ✅
   - `tlsoptions.traefik.io` ✅

**If CRDs missing:**
```bash
kubectl apply -f kubernetescrd/kubernetes-crd-definition-v1.yml
kubectl apply -f kubernetescrd/kubernetes-crd-rbac.yml
```

---

### Task 1.2: Document NodePort Allocation
**Priority:** High
**Effort:** Low

**NodePort Assignments:**
| NodePort | Service | Protocol | Purpose |
|----------|---------|----------|---------|
| 30001 | Traefik HTTP | TCP | HTTP traffic → Web UI |
| 30002 | Traefik HTTPS | TCP | HTTPS traffic → Web UI |
| 30003 | Node-RED Direct | TCP | Port 1880 → Node-RED UI |

---

### Task 1.3: Prepare TLS Certificates
**Priority:** Critical
**Effort:** Medium

**Steps:**
1. Obtain wildcard certificate for `*.${BASE_ENDPOINT_URL}`
2. Create Kubernetes secret:
   ```bash
   kubectl create secret tls tls-secret \
     --cert=edge/ssl/cert.pem \
     --key=edge/ssl/cert.key \
     --namespace=default
   ```
3. Verify secret:
   ```bash
   kubectl get secret tls-secret -o yaml
   ```

---

### Task 1.4: MQTT Broker Configuration (Informational Only)
**Priority:** Low
**Effort:** Low
**Status:** ⏭️ Not Required for Traefik

> **Note:** Node-RED connects **outbound** to the MQTT broker directly via internet.
> Broker details are configured in `flows/flows.json`, not in Kubernetes/Traefik.

**MQTT Configuration Location:**
- File: `flows/flows.json`
- Node-RED config nodes contain broker hostnames
- No Kubernetes resources needed for MQTT routing

---

## Phase 2: Application Deployments

> **Status:** ✅ COMPLETED
>
> **Files Created:**
> - `web-ui/web-ui-0-app.yml` - Web UI deployment (split from combined pod)
> - `nodered/nodered-0-app.yml` - Node-RED deployment (split from combined pod)
>
> **Architecture Decision:** Split into separate pods for:
> - Independent scaling
> - Independent updates/rollbacks
> - Fault isolation
> - Easier maintenance

### Task 2.1: Create Web UI Deployment
**Priority:** High
**Effort:** Medium
**Status:** ✅ Completed

**File Created:** `web-ui/web-ui-0-app.yml`

**Steps:**
1. Create directory structure:
   ```bash
   mkdir -p web-ui
   mkdir -p /mnt/data/web-ui/data.d
   ```

2. Create deployment YAML with:
   - Deployment: `web-ui-0-app`
   - Image: `${REGISTRY_HOST}/web-ui:latest`
   - Ports: 80 (HTTP), 443 (HTTPS)
   - Service: ClusterIP type

3. Apply deployment:
   ```bash
   sed -i "s|\${REGISTRY_HOST}|${REGISTRY_HOST}|g" web-ui/web-ui-0-app.yml
   kubectl apply -f web-ui/web-ui-0-app.yml
   ```

4. Verify:
   ```bash
   kubectl get pods -l app=web-ui-0-app
   kubectl get svc web-ui-0-app
   ```

---

### Task 2.2: Create Node-RED Deployment
**Priority:** High
**Effort:** Medium

**File to Create:** `nodered/nodered-0-app.yml`

**Steps:**
1. Create directory structure:
   ```bash
   mkdir -p nodered
   mkdir -p /mnt/data/nodered/data.d
   chmod -R 1000:1000 /mnt/data/nodered/data.d
   ```

2. Create deployment YAML with:
   - Deployment: `nodered-0-app`
   - Image: `nodered/node-red:latest`
   - Port: 1880
   - Service: ClusterIP type

3. Apply deployment:
   ```bash
   kubectl apply -f nodered/nodered-0-app.yml
   ```

4. Verify:
   ```bash
   kubectl get pods -l app=nodered-0-app
   kubectl get svc nodered-0-app
   ```

---

## Phase 3: Traefik Configuration Updates

> **Status:** ✅ COMPLETED
>
> **File Modified:** `edge/edge-0-traefik.yml`
>
> **Changes:**
> - Added entry point: nodered (1880)
> - Added container port for Node-RED
> - Added NodePort: 30003 (Node-RED)
> - Added basic-auth middleware and auth-secret

### Task 3.1: Add New Entry Points to Traefik Deployment
**Priority:** Critical
**Status:** ✅ Completed
**Effort:** Medium

**File to Modify:** `edge/edge-0-traefik.yml`

**Steps:**
1. Backup existing configuration:
   ```bash
   cp edge/edge-0-traefik.yml edge/edge-0-traefik.yml.bak
   ```

2. Add new entry point to Traefik container args:
   ```yaml
   args:
     - --entrypoints.nodered.Address=:1880   # NEW
   ```

3. Add new container port:
   ```yaml
   ports:
     - name: nodered
       containerPort: 1880
   ```

---

### Task 3.2: Update Traefik NodePort Service
**Priority:** Critical
**Effort:** Medium

**File to Modify:** `edge/edge-0-traefik.yml` (Service section)

**Steps:**
1. Add new NodePort mapping:
   ```yaml
   ports:
     - protocol: TCP
       name: nodered
       port: 1880
       nodePort: 30003
   ```

2. Apply changes:
   ```bash
   kubectl apply -f edge/edge-0-traefik.yml
   ```

3. Verify:
   ```bash
   kubectl get svc edge-0-traefik -o wide
   ```

---

## Phase 4: IngressRoute Configuration

> **Status:** ✅ COMPLETED
>
> **Files Created:**
> - `edge/web-ui-ingressroute.yml` - HTTP/HTTPS routes for admin-*
> - `edge/nodered-ingressroute.yml` - Route for mqtt-*:1880

### Task 4.1: Create HTTPS IngressRoute for admin-* (Web UI)
**Priority:** High
**Effort:** Medium
**Status:** ✅ Completed

**File to Create:** `edge/web-ui-ingressroute.yml`

**Steps:**
1. Create IngressRoute for HTTPS (port 443):
   ```yaml
   apiVersion: traefik.io/v1alpha1
   kind: IngressRoute
   metadata:
     name: web-ui-websecure-ingressroute
     namespace: default
   spec:
     entryPoints:
       - websecure
     routes:
       - match: Host(`admin-$BASE_ENDPOINT_URL`)
         kind: Rule
         services:
           - name: web-ui-0-app
             port: 443
         middlewares:
           - name: basic-auth
     tls:
       secretName: tls-secret
   ```

2. Add HTTP → HTTPS redirect IngressRoute

3. Apply:
   ```bash
   sed -i "s|\$BASE_ENDPOINT_URL|${BASE_ENDPOINT_URL}|g" edge/web-ui-ingressroute.yml
   kubectl apply -f edge/web-ui-ingressroute.yml
   ```

---

### Task 4.2: Create IngressRoute for mqtt-* (Node-RED UI)
**Priority:** High
**Effort:** Medium

**File to Create:** `edge/nodered-ingressroute.yml`

**Steps:**
1. Create IngressRoute for port 1880:
   ```yaml
   apiVersion: traefik.io/v1alpha1
   kind: IngressRoute
   metadata:
     name: nodered-mqtt-ui-ingressroute
     namespace: default
   spec:
     entryPoints:
       - nodered
     routes:
       - match: Host(`mqtt-$BASE_ENDPOINT_URL`)
         kind: Rule
         services:
           - name: nodered-0-app
             port: 1880
         middlewares:
           - name: basic-auth
   ```

2. Apply:
   ```bash
   sed -i "s|\$BASE_ENDPOINT_URL|${BASE_ENDPOINT_URL}|g" edge/nodered-ingressroute.yml
   kubectl apply -f edge/nodered-ingressroute.yml
   ```

---

## Phase 5: External MQTT Broker Routing

> **Status:** ⏭️ SKIPPED (Not Required)
>
> **Reason:** Node-RED connects **outbound** to the external MQTT broker directly via internet.
> The broker connection is configured in `flows/flows.json` with broker hostnames.
> No inbound MQTT traffic routing through Traefik is needed.
>
> **Not Needed:**
> - `mqtt/mqtt-external-service.yml` - Not created
> - `edge/mqtt-ingressroute-tcp.yml` - Not created
> - MQTT entry points (1883, 8883) not added to Traefik
> - NodePort 30003 reassigned to Node-RED UI instead of MQTT

---

## Phase 6: External Load Balancer Configuration

> **Status:** ✅ Using Fortigate Firewall
>
> **Implementation:** Fortigate VIP Port Forwarding
>
> **See:** `docs/plans/deployment-execution-plan.md` for detailed steps

### Task 6.1: Configure Fortigate VIP Port Forwarding
**Priority:** Critical
**Effort:** Medium
**Status:** Pending (Manual Configuration)

**Port Mapping Required:**
| External Port | NodePort | Service |
|---------------|----------|---------|
| 80 | 30001 | Traefik HTTP |
| 443 | 30002 | Traefik HTTPS |
| 1880 | 30003 | Node-RED UI |

**Fortigate VIP Configuration:**

| VIP Name | External IP | External Port | Mapped IP | Mapped Port |
|----------|-------------|---------------|-----------|-------------|
| vip-nodered-http | `<public-ip>` | 80 | `<k8s-node-ip>` | 30001 |
| vip-nodered-https | `<public-ip>` | 443 | `<k8s-node-ip>` | 30002 |
| vip-nodered-ui | `<public-ip>` | 1880 | `<k8s-node-ip>` | 30003 |

---

## Phase 7: CI/CD Pipeline Updates

> **Status:** ✅ COMPLETED
>
> **File Modified:** `.gitlab-ci.yml`
>
> **New Jobs Added:**
> - `deploy-webui` - Deploy Web UI (separate pod)
> - `deploy-nodered` - Deploy Node-RED (separate pod)
>
> **Modified Jobs:**
> - `deploy-edge` - Now includes IngressRoute deployments

### Task 7.1: Update GitLab CI/CD Configuration
**Priority:** High
**Effort:** Medium
**Status:** ✅ Completed

**File Modified:** `.gitlab-ci.yml`

**Steps:**
1. Add deploy-webui job:
   ```yaml
   deploy-webui:
     stage: deploy
     only:
       refs:
         - main
       changes:
         - web-ui/**/*
     script:
       - mkdir -p /mnt/data/web-ui/data.d
       - sed -i "s|\$BASE_ENDPOINT_URL|${BASE_ENDPOINT_URL}|g" web-ui/*.yml
       - sed -i "s|\${REGISTRY_HOST}|${REGISTRY_HOST}|g" web-ui/*.yml
       - kubectl apply -f web-ui/
   ```

2. Add deploy-nodered job:
   ```yaml
   deploy-nodered:
     stage: deploy
     only:
       refs:
         - main
       changes:
         - nodered/**/*
     script:
       - mkdir -p /mnt/data/nodered/data.d
       - chmod -R 1000:1000 /mnt/data/nodered/data.d
       - sed -i "s|\$BASE_ENDPOINT_URL|${BASE_ENDPOINT_URL}|g" nodered/*.yml
       - kubectl apply -f nodered/
   ```

---

## Verification Tasks

### V1: Verify Traefik Entry Points
```bash
kubectl logs -l app=edge-0-traefik | grep -E "entrypoint|Starting"
# Expected: web, websecure, nodered
```

### V2: Verify All Services
```bash
kubectl get svc edge-0-traefik web-ui-0-app nodered-0-app
```

### V3: Test HTTP → HTTPS Redirect (Web UI)
```bash
curl -I -H "Host: admin-${BASE_ENDPOINT_URL}" http://<node-ip>:30001
# Expected: 301 Moved Permanently
```

### V4: Test HTTPS Routing (Web UI)
```bash
curl -k -H "Host: admin-${BASE_ENDPOINT_URL}" https://<node-ip>:30002
# Expected: Web UI HTML response
```

### V5: Test Node-RED UI
```bash
curl -H "Host: mqtt-${BASE_ENDPOINT_URL}" http://<node-ip>:30003
# Expected: Node-RED UI HTML response
```

---

## Files Summary

### Files to Create
| File | Description |
|------|-------------|
| `web-ui/web-ui-0-app.yml` | Web UI deployment + service |
| `nodered/nodered-0-app.yml` | Node-RED deployment + service |
| `edge/web-ui-ingressroute.yml` | Web UI IngressRoutes |
| `edge/nodered-ingressroute.yml` | Node-RED IngressRoute |

### Files to Modify
| File | Changes |
|------|---------|
| `edge/edge-0-traefik.yml` | Add nodered entry point + NodePort |
| `.gitlab-ci.yml` | Add deploy-webui, deploy-nodered |

---

## Risk Mitigation Checklist

- [ ] Backup existing Traefik configuration before changes
- [ ] Test DNS resolution for `*.${BASE_ENDPOINT_URL}`
- [ ] Confirm firewall rules allow ports 80, 443, 1880
- [ ] Prepare rollback plan for Traefik configuration
- [ ] Monitor Traefik logs during deployment

---

## Implementation Order

1. **Phase 1** → Prerequisites (CRDs, TLS)
2. **Phase 2** → Deploy Web UI and Node-RED containers
3. **Phase 3** → Update Traefik entry points and ports
4. **Phase 4** → Create HTTP/HTTPS IngressRoutes
5. **Phase 5** → ~~Configure external MQTT routing~~ (SKIPPED - not needed)
6. **Phase 6** → Setup external load balancer
7. **Phase 7** → Update CI/CD pipeline
8. **Verification** → Run all verification tests
