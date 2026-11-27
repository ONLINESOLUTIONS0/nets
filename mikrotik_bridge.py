import sys
import json

# Import original python module
sys.path.append(r"C:\Users\ABSNET\Desktop\software\python-netmon\python-netmon")
from mikrotik_client import MikroTikClient

def main():
    try:
        # Read JSON from file passed as argument
        if len(sys.argv) < 2:
            print(json.dumps({'success': False, 'message': 'No file argument provided'}))
            return
            
        temp_file = sys.argv[1]
        with open(temp_file, 'r') as f:
            payload = json.load(f)
        
        router = payload.get('router', {})
        action = payload.get('action')
        args = payload.get('args', {})
        
        client = MikroTikClient(router.get('ip'), router.get('user'), router.get('password'))
        success, msg = client.connect()
        if not success:
            print(json.dumps({'success': False, 'message': msg}))
            return
            
        if action == 'sync_pppoe_secret':
            success, msg = client.sync_pppoe_secret(**args)
            print(json.dumps({'success': success, 'message': msg}))
        elif action == 'delete_pppoe_secret':
            success, msg = client.delete_pppoe_secret(args.get('username'))
            print(json.dumps({'success': success, 'message': msg}))
        elif action == 'sync_subscriber':
            sub = args.get('subscriber', {})
            plan = args.get('plan') or {}
            conn_type = sub.get('connection_type', 'PPPoE')
            status = sub.get('status', 'Active')
            enabled = (status == 'Active')
            sub_id = sub.get('id', '')
            full_name = sub.get('full_name', '')
            comment = f"Sub#{sub_id} - {full_name}"
            mac = sub.get('mac_address', '')
            remote_ip = sub.get('static_ip', '')
            public_ip = sub.get('public_ip', '')
            profile = sub.get('mikrotik_profile') or plan.get('plan_name', 'default')
            isp_route = sub.get('isp_route', 'Auto')
            nat_out = sub.get('nat_out_interface', 'Auto')

            messages = []
            success_flag = True

            # 1. Main Connection Sync
            if conn_type == 'PPPoE':
                s, m = client.sync_pppoe_secret(
                    username=sub.get('pppoe_username'),
                    password=sub.get('pppoe_password'),
                    profile=profile,
                    remote_ip=remote_ip,
                    comment=comment,
                    enabled=enabled
                )
                messages.append(m)
                success_flag = success_flag and s
            elif conn_type == 'DHCP':
                s, m = client.sync_dhcp_lease(mac, remote_ip, comment, enabled)
                messages.append(m)
                success_flag = success_flag and s
            elif conn_type == 'Static':
                s, m = client.sync_arp_entry(mac, remote_ip, interface=None, comment=comment, enabled=enabled)
                messages.append(m)
                success_flag = success_flag and s
            else:
                messages.append(f"Skipped main sync for connection type: {conn_type}")

            # 2. Simple Queue Sync
            q_name = sub.get('mikrotik_queue') or f"queue_{sub.get('pppoe_username') if sub.get('pppoe_username') else f'sub_{sub_id}'}"
            if q_name and remote_ip:
                dl = plan.get('download_mbps', 10) if plan else sub.get('download_mbps', 10)
                ul = plan.get('upload_mbps', 5) if plan else sub.get('upload_mbps', 5)
                prio = plan.get('priority', 8) if plan else 8
                sq, mq = client.sync_simple_queue(q_name, remote_ip, max_limit_dl=dl, max_limit_ul=ul, priority=prio, comment=f"NetMon Sub ID: {sub_id}", enabled=enabled)
                messages.append(mq)

            # 3. Address List (ISP Route)
            if isp_route and isp_route != 'Auto' and remote_ip:
                sa, ma = client.sync_isp_address_list(remote_ip, isp_route, enabled=enabled)
                messages.append(ma)

            # 4. NAT Rules
            if public_ip and remote_ip:
                sn, mn = client.sync_nat_rules(sub_id, remote_ip, public_ip, enabled=enabled, isp_name=isp_route, out_interface=nat_out)
                messages.append(mn)
            elif remote_ip:
                sn, mn = client.sync_nat_rules(sub_id, remote_ip, None, enabled=enabled, isp_name=isp_route, out_interface=nat_out)
                messages.append(mn)

            # 5. Firewall Drop
            if remote_ip:
                sf, mf = client.sync_firewall_drop(sub_id, remote_ip, drop=not enabled)
                messages.append(mf)

            print(json.dumps({'success': success_flag, 'message': " | ".join(messages)}))
        elif action == 'traffic_bulk':
            traffic = {}
            online = {}
            queues = client.get_simple_queues()
            for q in queues:
                name = q.get('name', '')
                bytes_ = q.get('bytes', '0/0').split('/')
                ul_bytes = int(bytes_[0]) if len(bytes_) == 2 else 0
                dl_bytes = int(bytes_[1]) if len(bytes_) == 2 else 0
                traffic[name] = {
                    'total_download_bytes': dl_bytes,
                    'total_upload_bytes': ul_bytes
                }
            active = client.get_ppp_active()
            for a in active:
                user = a.get('name', '')
                if user:
                    online[user] = True
            
            print(json.dumps({'success': True, 'traffic': traffic, 'online': online}))
        else:
            print(json.dumps({'success': False, 'message': 'Unknown action'}))
            
        client.close()
    except Exception as e:
        print(json.dumps({'success': False, 'message': str(e)}))

if __name__ == '__main__':
    main()
