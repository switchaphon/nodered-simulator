# Deployment Execution Plan

**Project:** Node-RED Water Management Simulator
**Date:** February 2, 2026
**Status:** Ready for Deployment

---

## Overview

All configuration files have been created. This document provides step-by-step instructions to deploy the infrastructure to Kubernetes via GitLab CI/CD.

### Final Architecture

| Subdomain | External Port | NodePort | Backend Service |
|-----------|---------------|----------|-----------------|
| `admin-${BASE_ENDPOINT_URL}` | 80 | 30001 | Web UI (HTTP→HTTPS redirect) |
| `admin-${BASE_ENDPOINT_URL}` | 443 | 30002 | Web UI (Laravel) |
| `mqtt-${BASE_ENDPOINT_URL}` | 1880 | 30003 | Node-RED UI |

---

## Pre-Deployment Checklist

### Step 1: Verify GitLab CI/CD Variables

SSH into GitLab or check GitLab UI → Settings → CI/CD → Variables:

```
Required Variables:
├── BASE_ENDPOINT_URL        (e.g., "example.com")
├── GITLAB_REGISTRY_HOST     (e.g., "registry.gitlab.com")
├── GITLAB_REGISTRY_USER     (registry username)
└── GITLAB_REGISTRY_PASSWORD (registry password/token)
```

**Action:** Confirm all variables are set in GitLab project settings.

- [ ] `BASE_ENDPOINT_URL` is set
- [ ] `GITLAB_REGISTRY_HOST` is set
- [ ] `GITLAB_REGISTRY_USER` is set
- [ ] `GITLAB_REGISTRY_PASSWORD` is set

---

### Step 2: Verify TLS Certificate

Check if TLS secret exists in cluster:

```bash
kubectl get secret tls-secret -n default
```

**If missing, create it:**

```bash
kubectl create secret tls tls-secret \
  --cert=/path/to/cert.pem \
  --key=/path/to/cert.key \
  --namespace=default
```

- [ ] TLS secret `tls-secret` exists in default namespace

---

### Step 3: Verify Docker Images Exist

Check that required images are built and pushed:

```bash
# Check registry for images
docker login $GITLAB_REGISTRY_HOST
docker pull $GITLAB_REGISTRY_HOST/grandline/rpro/simulator/nodered-simulator/nodered:latest
docker pull $GITLAB_REGISTRY_HOST/grandline/rpro/simulator/nodered-simulator/webui:latest
```

**If images don't exist:**
1. Go to GitLab → CI/CD → Pipelines
2. Run `build-nodered` job manually
3. Run `build-webui` job manually

- [ ] Node-RED image exists in registry
- [ ] Web UI image exists in registry

---

## Deployment Steps

### Step 4: Commit and Push Changes

```bash
cd /path/to/nodered-simulator

# Check current status
git status

# Stage all changes
git add .

# Commit with descriptive message
git commit -m "feat: add internet inbound traffic routing

- Add Traefik entry points (web, websecure, nodered)
- Add NodePort services (30001, 30002, 30003)
- Add IngressRoutes for admin-* and mqtt-* subdomains
- Split deployments: web-ui and nodered separate pods
- Remove MQTT routing (Node-RED connects outbound)
- Update CI/CD pipeline with new deploy jobs"

# Push to GitLab
git push origin main
```

- [ ] Changes committed
- [ ] Changes pushed to GitLab

---

### Step 5: Deploy Traefik (Edge)

**GitLab UI:**
1. Go to CI/CD → Pipelines
2. Find the latest pipeline
3. Click `deploy-edge` job
4. Click "Run" (manual trigger)

**What this deploys:**
- Traefik Deployment with entry points (80, 443, 1880)
- NodePort Service (30001, 30002, 30003)
- TLS Options
- Basic Auth Middleware
- IngressRoutes for admin-* and mqtt-*

**Verify:**
```bash
kubectl get pods -l app=edge-0-traefik
kubectl get svc edge-0-traefik
kubectl logs -l app=edge-0-traefik | head -50
```

- [ ] `deploy-edge` job completed successfully
- [ ] Traefik pod is Running
- [ ] NodePort service shows ports 30001, 30002, 30003

---

### Step 6: Deploy Web UI

**GitLab UI:**
1. Go to CI/CD → Pipelines
2. Click `deploy-webui` job
3. Click "Run" (manual trigger)

**What this deploys:**
- Web UI Deployment
- ClusterIP Service (port 80)

**Verify:**
```bash
kubectl get pods -l app=web-ui-0-app
kubectl get svc web-ui-0-app
```

- [ ] `deploy-webui` job completed successfully
- [ ] Web UI pod is Running
- [ ] Service is active

---

### Step 7: Deploy Node-RED

**GitLab UI:**
1. Go to CI/CD → Pipelines
2. Click `deploy-nodered` job
3. Click "Run" (manual trigger)

**What this deploys:**
- Node-RED Deployment
- ClusterIP Service (port 1880)

**Verify:**
```bash
kubectl get pods -l app=nodered-0-app
kubectl get svc nodered-0-app
```

- [ ] `deploy-nodered` job completed successfully
- [ ] Node-RED pod is Running
- [ ] Service is active

---

## Fortigate Firewall Configuration

### Step 8: Create VIP Port Forwarding Rules

**Login to Fortigate → Policy & Objects → Virtual IPs**

Create 3 VIP entries:

#### VIP 1: Web UI HTTP (Port 80)
```
Name:           vip-nodered-http
Interface:      <wan-interface>
Type:           Static NAT
External IP:    <public-ip>
Mapped IP:      <k8s-node-ip>
Port Forwarding: Enable
External Port:  80
Mapped Port:    30001
Protocol:       TCP
```

#### VIP 2: Web UI HTTPS (Port 443)
```
Name:           vip-nodered-https
Interface:      <wan-interface>
Type:           Static NAT
External IP:    <public-ip>
Mapped IP:      <k8s-node-ip>
Port Forwarding: Enable
External Port:  443
Mapped Port:    30002
Protocol:       TCP
```

#### VIP 3: Node-RED UI (Port 1880)
```
Name:           vip-nodered-ui
Interface:      <wan-interface>
Type:           Static NAT
External IP:    <public-ip>
Mapped IP:      <k8s-node-ip>
Port Forwarding: Enable
External Port:  1880
Mapped Port:    30003
Protocol:       TCP
```

- [ ] VIP for port 80 → 30001 created
- [ ] VIP for port 443 → 30002 created
- [ ] VIP for port 1880 → 30003 created

---

### Step 9: Create Firewall Policies

**Fortigate → Policy & Objects → Firewall Policy**

Create policies to allow traffic through VIPs:

```
Name:           allow-nodered-inbound
Incoming:       <wan-interface>
Outgoing:       <lan-interface>
Source:         all (or restrict to specific IPs)
Destination:    vip-nodered-http, vip-nodered-https, vip-nodered-ui
Service:        HTTP, HTTPS, TCP/1880
Action:         Accept
NAT:            Enable
Log:            Enable (recommended)
```

- [ ] Firewall policy created
- [ ] Policy is enabled

---

### Step 10: Configure DNS

Add DNS records pointing to your public IP:

| Record Type | Name | Value |
|-------------|------|-------|
| A | `admin-${BASE_ENDPOINT_URL}` | `<public-ip>` |
| A | `mqtt-${BASE_ENDPOINT_URL}` | `<public-ip>` |

Or use wildcard:

| Record Type | Name | Value |
|-------------|------|-------|
| A | `*.${BASE_ENDPOINT_URL}` | `<public-ip>` |

- [ ] DNS A record for admin-* configured
- [ ] DNS A record for mqtt-* configured
- [ ] DNS propagation verified (use `nslookup` or `dig`)

---

## Verification Tests

### Step 11: Test Internal Connectivity (from K8s node)

```bash
# Test Traefik HTTP
curl -I http://127.0.0.1:30001
# Expected: HTTP response (redirect or 404)

# Test Traefik HTTPS
curl -Ik https://127.0.0.1:30002
# Expected: HTTPS response

# Test Node-RED
curl http://127.0.0.1:30003
# Expected: Node-RED HTML or redirect
```

- [ ] Port 30001 responds
- [ ] Port 30002 responds
- [ ] Port 30003 responds

---

### Step 12: Test Host Header Routing (from K8s node)

```bash
# Replace with your actual BASE_ENDPOINT_URL
BASE_URL="your-domain.com"

# Test Web UI HTTP redirect
curl -I -H "Host: admin-$BASE_URL" http://127.0.0.1:30001
# Expected: 301 redirect to HTTPS

# Test Web UI HTTPS
curl -Ik -H "Host: admin-$BASE_URL" https://127.0.0.1:30002
# Expected: 200 OK or 401 (basic auth)

# Test Node-RED UI
curl -H "Host: mqtt-$BASE_URL" http://127.0.0.1:30003
# Expected: Node-RED HTML
```

- [ ] HTTP→HTTPS redirect works
- [ ] HTTPS routing works
- [ ] Node-RED routing works

---

### Step 13: Test External Access (from internet)

```bash
# Replace with your actual domain
BASE_URL="your-domain.com"

# Test Web UI
curl -Ik https://admin-$BASE_URL
# Expected: 200 OK or 401 Unauthorized (basic auth prompt)

# Test Node-RED UI
curl http://mqtt-$BASE_URL:1880
# Expected: Node-RED HTML or 401 (basic auth)

# Browser test
# Open: https://admin-$BASE_URL
# Open: http://mqtt-$BASE_URL:1880
```

- [ ] External HTTPS access works
- [ ] External Node-RED access works
- [ ] Basic auth prompts appear

---

## Troubleshooting

### Common Issues

#### Traefik not routing traffic
```bash
# Check Traefik logs
kubectl logs -l app=edge-0-traefik -f

# Check IngressRoutes
kubectl get ingressroute -A
kubectl describe ingressroute web-ui-websecure-ingressroute
```

#### Services not reachable
```bash
# Check all pods are running
kubectl get pods -A

# Check services
kubectl get svc -A

# Check endpoints
kubectl get endpoints
```

#### Certificate issues
```bash
# Verify TLS secret
kubectl get secret tls-secret -o yaml

# Check certificate dates
kubectl get secret tls-secret -o jsonpath='{.data.tls\.crt}' | base64 -d | openssl x509 -noout -dates
```

#### DNS not resolving
```bash
# Check DNS propagation
nslookup admin-$BASE_URL
dig admin-$BASE_URL

# Test with IP directly
curl -Ik -H "Host: admin-$BASE_URL" https://<public-ip>
```

---

## Rollback Plan

If deployment fails:

```bash
# Delete deployments
kubectl delete -f edge/edge-0-traefik.yml
kubectl delete -f edge/web-ui-ingressroute.yml
kubectl delete -f edge/nodered-ingressroute.yml
kubectl delete -f web-ui/web-ui-0-app.yml
kubectl delete -f nodered/nodered-0-app.yml

# Re-apply previous working configuration
git checkout HEAD~1 -- edge/ web-ui/ nodered/
kubectl apply -f edge/
kubectl apply -f web-ui/
kubectl apply -f nodered/
```

---

## Summary Checklist

### Pre-Deployment
- [ ] GitLab CI/CD variables configured
- [ ] TLS certificate secret exists
- [ ] Docker images built and pushed

### Kubernetes Deployment
- [ ] `deploy-edge` job completed
- [ ] `deploy-webui` job completed
- [ ] `deploy-nodered` job completed
- [ ] All pods Running

### Network Configuration
- [ ] Fortigate VIP rules created (80→30001, 443→30002, 1880→30003)
- [ ] Firewall policy allows inbound traffic
- [ ] DNS records configured

### Verification
- [ ] Internal connectivity works
- [ ] Host header routing works
- [ ] External access works
- [ ] Basic auth prompts appear

---

## Next Steps After Deployment

1. **Change default password** - Update `auth-secret` with new htpasswd
2. **Monitor logs** - Set up log aggregation for Traefik
3. **Set up monitoring** - Consider Prometheus/Grafana for metrics
4. **Backup strategy** - Ensure persistent volumes are backed up

---

## Phase Completion Tracking

| Phase | Description | Status | Completed By | Date |
|-------|-------------|--------|--------------|------|
| 1 | Pre-Deployment Checklist | ⬜ Pending | | |
| 2 | Kubernetes Deployment | ⬜ Pending | | |
| 3 | Fortigate Configuration | ⬜ Pending | | |
| 4 | DNS Configuration | ⬜ Pending | | |
| 5 | Verification Tests | ⬜ Pending | | |

**Status Legend:** ⬜ Pending | 🔄 In Progress | ✅ Complete | ❌ Blocked

---

## Lessons Learned

_Document any issues encountered during deployment and their resolutions:_

| Issue | Root Cause | Resolution | Prevention |
|-------|------------|------------|------------|
| | | | |

---

## Sign-Off

| Role | Name | Signature | Date |
|------|------|-----------|------|
| Deployed By | | | |
| Verified By | | | |
| Approved By | | | |

---

## Appendix A: Quick Reference Commands

### Check Deployment Status
```bash
# All pods status
kubectl get pods -o wide

# All services
kubectl get svc

# Traefik routing
kubectl get ingressroute -A

# Pod logs
kubectl logs -l app=edge-0-traefik --tail=100
kubectl logs -l app=web-ui-0-app --tail=100
kubectl logs -l app=nodered-0-app --tail=100
```

### Restart Services
```bash
# Restart Traefik
kubectl rollout restart deployment edge-0-traefik

# Restart Web UI
kubectl rollout restart deployment web-ui-0-app

# Restart Node-RED
kubectl rollout restart deployment nodered-0-app
```

### Update Basic Auth Password
```bash
# Generate new htpasswd
htpasswd -nb admin newpassword | base64

# Edit secret
kubectl edit secret auth-secret
# Replace 'users' value with new base64 string

# Or delete and recreate
kubectl delete secret auth-secret
kubectl create secret generic auth-secret \
  --from-literal=users='admin:$apr1$...'
```

---

## Appendix B: Port Reference

| Layer | Port | Protocol | Description |
|-------|------|----------|-------------|
| Internet | 80 | TCP | HTTP (redirects to HTTPS) |
| Internet | 443 | TCP | HTTPS (Web UI) |
| Internet | 1880 | TCP | Node-RED UI |
| NodePort | 30001 | TCP | Traefik HTTP entry |
| NodePort | 30002 | TCP | Traefik HTTPS entry |
| NodePort | 30003 | TCP | Traefik Node-RED entry |
| ClusterIP | 80 | TCP | Web UI Service |
| ClusterIP | 1880 | TCP | Node-RED Service |
| Container | 80 | TCP | Web UI (Laravel) |
| Container | 1880 | TCP | Node-RED |

---

## Appendix C: Environment Variables Reference

| Variable | Description | Example |
|----------|-------------|---------|
| `BASE_ENDPOINT_URL` | Base domain for routing | `example.com` |
| `GITLAB_REGISTRY_HOST` | Container registry host | `registry.gitlab.com` |
| `GITLAB_REGISTRY_USER` | Registry username | `deploy-token-user` |
| `GITLAB_REGISTRY_PASSWORD` | Registry password/token | `glpat-xxxx` |
| `REGISTRY_IMAGE_TAG` | Image tag (auto-set) | `abc1234` (commit SHA) |

---

**Document Version:** 1.0
**Created:** February 2, 2026
**Last Updated:** February 3, 2026
